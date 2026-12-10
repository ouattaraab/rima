<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Notification\Notifications\Phase2\EarlyRenewalRequested;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Services\VehicleTagService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * F02 - Identification des vehicules a renouveler + rapprochement avec le programme.
 *
 * Respecte :
 *   - RG-F02-01 : date_echeance = date_mise_disposition + PRM-02 par direction x contrat (Lot 1)
 *   - RG-F02-02 : alerte X mois avant echeance (PRM-03)
 *   - RG-F02-03 : vehicule statut 'En service' obligatoire (Lot 3 + CT-F02-02)
 *   - RG-F02-04 : tag 'renouvellement_programme' sur le VEHICLE (Lot 4)
 *   - RG-F02-05 : un vehicle = une seule program_line de renouvellement active
 *   - RG-F02-06 : renouvellement anticipe -> soumission automatique + DCGFL inconditionnel (Lot 2)
 *   - RG-F02-07 : rapprochement met a jour program_line.replaced_vehicle_id
 *   - RG-F02-08 : annulation retire le tag et historise (Lot 4)
 *   - CT-F02-01 : vehicule deja engage -> bloquant
 *   - CT-F02-02 : vehicule hors 'En service' -> bloquant
 *
 * Regle operationnelle F02 : SEULES les program_lines de type 'renouvellement'
 *   necessitent un rapprochement avec un vehicule du parc. Les lignes de type
 *   'extension' n'ont pas de vehicule a remplacer ; elles sortent du perimetre
 *   F02 (programLinesAwaitingMatching, match, requestEarlyRenewal, MatchRenewalRequest).
 */
class RenewalMatchingService
{
    public function __construct(
        protected PrmResolver $prm,
        protected VehicleTagService $tagService,
        protected ?AuditService $audit = null,
    ) {
        $this->audit ??= app(AuditService::class);
    }

    /**
     * Vehicules proches de leur echeance theorique de renouvellement.
     * Fenetre = aujourd'hui -> aujourd'hui + alertMonths.
     *
     * Lot 3 F02 : filtre strict status = 'En service' (RG-F02-03).
     */
    public function vehiclesDueForRenewal(?int $alertMonths = null): Builder
    {
        $alertMonths ??= $this->prm->renewalAlertMonths();
        $today = CarbonImmutable::today();
        $horizon = $today->addMonths($alertMonths);

        return Vehicle::query()
            ->whereNotNull('theoretical_renewal_date')
            ->whereBetween('theoretical_renewal_date', [$today->toDateString(), $horizon->toDateString()])
            ->where('status', Vehicle::STATUS_IN_SERVICE); // Lot 3 F02
    }

    /**
     * Program_lines en attente de rapprochement (origin budget, pas encore liees a un vehicle).
     *
     * CDC F02 : seules les lignes need_type='renouvellement' sont concernees ;
     * les 'extension' n'ont pas de vehicule a remplacer.
     */
    public function programLinesAwaitingMatching(): Builder
    {
        return ProgramLine::query()
            ->where('origin', 'budget')
            ->whereNull('replaced_vehicle_id')
            ->whereIn('status', ['draft', 'planned'])
            ->whereIn('nature', ['Vehicule', 'Moto'])
            ->where('need_type', 'renouvellement');
    }

    /**
     * Suggestion automatique : propose les vehicles les plus pertinents pour une program_line.
     * Critere : meme direction (structure_ci similaire) + meme categorie + plus anciens d'abord.
     *
     * Lot 3 F02 : filtre strict status = 'En service'.
     */
    public function suggestVehiclesFor(ProgramLine $line, int $limit = 10): Collection
    {
        // Sous-requete : exclure les vehicules deja associes a une program_line active (RG-F02-05)
        $alreadyMatched = ProgramLine::query()
            ->whereNotNull('replaced_vehicle_id')
            ->whereNotIn('status', ['cancelled', 'exited'])
            ->select('replaced_vehicle_id');

        $query = Vehicle::query()
            ->where('status', Vehicle::STATUS_IN_SERVICE) // Lot 3 F02
            ->whereNotIn('id', $alreadyMatched);

        // meme categorie si possible
        if ($line->category_code) {
            $query->where(function ($q) use ($line) {
                $q->where('category', $line->category_code)->orWhereNull('category');
            });
        }

        // meme structure si possible
        if ($line->structure_code) {
            $query->orderByRaw('CASE WHEN structure_ci LIKE ? THEN 0 ELSE 1 END', [$line->structure_code . '%']);
        }

        // Les plus anciens en priorite
        return $query
            ->orderBy('theoretical_renewal_date')
            ->orderBy('commissioning_date')
            ->limit($limit)
            ->get();
    }

    /**
     * Rapprochement d'une program_line et d'un vehicle a renouveler.
     *
     * Lot 3 F02 (CT-F02-02) : seul le statut 'En service' est autorise.
     * Lot 4 F02 (RG-F02-04/08) : tag pose sur le VEHICLE + audit log + historique.
     *
     * @throws RuntimeException si le vehicle est hors 'En service' ou deja associe.
     */
    public function match(ProgramLine $line, Vehicle $vehicle, ?string $userId = null): void
    {
        // Regle F02 : seul le besoin 'renouvellement' est rapprochable (les 'extension'
        // n'ont pas de vehicule a remplacer). Garde-fou meme si l'UI filtre deja.
        if ($line->need_type !== 'renouvellement') {
            throw new RuntimeException(
                "Rapprochement refuse : la ligne {$line->equipment_code} est de type '{$line->need_type}'. "
                . "Seules les lignes de type 'renouvellement' peuvent etre rapprochees avec un vehicule."
            );
        }

        // Lot 3 F02 - CT-F02-02 : seul 'En service' est autorise.
        if ($vehicle->status !== Vehicle::STATUS_IN_SERVICE) {
            throw new RuntimeException(
                "Rapprochement refuse : vehicule au statut {$vehicle->status} (CT-F02-02). "
                . 'Seul le statut "En service" est autorise.'
            );
        }

        // RG-F02-05 / CT-F02-01 : unicite du renouvellement actif
        $existing = ProgramLine::query()
            ->where('replaced_vehicle_id', $vehicle->id)
            ->whereNotIn('status', ['cancelled', 'exited'])
            ->where('id', '!=', $line->id)
            ->first();

        if ($existing) {
            throw new RuntimeException(
                "Le vehicule {$vehicle->registration_number} est deja associe a la ligne "
                . "{$existing->equipment_code} (statut : {$existing->status}). CT-F02-01 / RG-F02-05."
            );
        }

        DB::transaction(function () use ($line, $vehicle, $userId) {
            $line->update([
                'replaced_vehicle_id' => $vehicle->id,
                'need_type'           => 'renouvellement',
                'matched_at'          => now(),
                'matched_by'          => $userId,
            ]);

            // Lot 4 F02 - RG-F02-04 : tag pose sur le VEHICLE (pas sur la program_line).
            $this->tagService->addTag(
                $vehicle,
                VehicleTagService::TAG_RENEWAL_PROGRAM,
                "Rapprochement F02 avec ligne {$line->equipment_code}"
            );

            // Audit log explicite.
            $this->audit->log(
                action: 'renewal.matched',
                entityType: 'ProgramLine',
                entityId: $line->id,
                userId: $userId,
                source: 'web',
            );
        });
    }

    /**
     * Casse un rapprochement existant.
     *
     * Lot 4 F02 - RG-F02-08 : retire le tag du vehicle et historise.
     */
    public function unmatch(ProgramLine $line, ?string $userId = null, ?string $reason = null): void
    {
        $vehicleId = $line->replaced_vehicle_id;
        $vehicle = $vehicleId ? Vehicle::find($vehicleId) : null;

        DB::transaction(function () use ($line, $vehicle, $userId, $reason) {
            $line->update([
                'replaced_vehicle_id' => null,
                'unmatched_at'        => now(),
                'unmatched_by'        => $userId,
                'unmatch_reason'      => $reason,
            ]);

            if ($vehicle) {
                $this->tagService->removeTag(
                    $vehicle,
                    VehicleTagService::TAG_RENEWAL_PROGRAM,
                    "Annulation rapprochement F02 ligne {$line->equipment_code}" . ($reason ? " : {$reason}" : '')
                );
            }

            $this->audit->log(
                action: 'renewal.unmatched',
                entityType: 'ProgramLine',
                entityId: $line->id,
                userId: $userId,
                source: 'web',
            );
        });
    }

    /**
     * Renouvellement anticipe (RG-F02-06 / CT-F02-03) : cree une OutOfBudgetRequest
     * avec need_type=renouvellement_anticipe.
     *
     * Lot 2 F02 : la demande est SOUMISE AUTOMATIQUEMENT (etat 'submitted').
     *   -> Court-circuite OutOfBudgetWorkflowService::submit() et sa verification
     *      d'attachement signe (CT-F03-02). Le CDC Phase 2 impose la validation DCGFL
     *      inconditionnelle pour un renouvellement anticipe ; la justification textuelle
     *      ($data['justification']) tient lieu de piece. Si le process impose plus tard
     *      des PJ scannees, l'utilisateur pourra les ajouter via F03 apres soumission.
     * Lot 2 F02 : requiresDcgflCoValidation() retourne true inconditionnellement pour
     *   need_type='renouvellement_anticipe' (OutOfBudgetWorkflowService::requiresDcgflCoValidation).
     * Lot 6 F02 : notification envoyee aux DCGFL apres commit (DB::afterCommit).
     *
     * @throws RuntimeException si le vehicle n'est pas eligible
     */
    public function requestEarlyRenewal(
        Vehicle $vehicle,
        array $data,
        ?string $userId = null,
    ): OutOfBudgetRequest {
        // Lot 3 F02 (CT-F02-02) : seul 'En service' est eligible a un renouvellement anticipe.
        if ($vehicle->status !== Vehicle::STATUS_IN_SERVICE) {
            throw new RuntimeException(
                "Renouvellement anticipe refuse : vehicule au statut {$vehicle->status} (CT-F02-02). "
                . 'Seul le statut "En service" est autorise.'
            );
        }

        // RG-F02-05 : unicite du renouvellement actif.
        $existing = ProgramLine::query()
            ->where('replaced_vehicle_id', $vehicle->id)
            ->whereNotIn('status', ['cancelled', 'exited'])
            ->first();

        if ($existing) {
            throw new RuntimeException(
                "Ce vehicule est deja associe a la ligne {$existing->equipment_code}. "
                . 'CT-F02-01 / RG-F02-05.'
            );
        }

        $existingOob = OutOfBudgetRequest::query()
            ->where('replaced_vehicle_id', $vehicle->id)
            ->whereNotIn('state', ['rejected'])
            ->first();

        if ($existingOob) {
            throw new RuntimeException(
                "Une demande hors budget est deja en cours pour ce vehicule ({$existingOob->request_number}, etat {$existingOob->state})."
            );
        }

        return DB::transaction(function () use ($vehicle, $data, $userId) {
            $request = OutOfBudgetRequest::create([
                'request_number'         => $this->nextOutOfBudgetNumber(),
                'need_type'              => 'renouvellement_anticipe',
                'motif'                  => $data['motif'] ?? 'Renouvellement anticipe',
                'detailed_justification' => $data['justification'] ?? null,
                'requesting_direction'   => $data['requesting_direction'] ?? ($vehicle->user_direction ?? ''),
                'beneficiary_matricule'  => $data['beneficiary_matricule'] ?? null,
                'beneficiary_pool'       => (bool) ($data['beneficiary_pool'] ?? false),
                'nature'                 => $vehicle->vehicle_type === 'Moto' ? 'Moto' : 'Vehicule',
                'category_code'          => $vehicle->category ?? '',
                'quantity'               => 1,
                'unit_estimate'          => $data['unit_estimate'] ?? null,
                'desired_delivery_date'  => $data['desired_delivery_date'] ?? null,
                'replaced_vehicle_id'    => $vehicle->id,
                // Lot 2 F02 : soumission automatique (plutot que draft).
                'state'                  => 'submitted',
                'submission_date'        => now(),
                'created_by'             => $userId,
            ]);

            // Lot 4 F02 - RG-F02-04 : tag pose sur le VEHICLE (en attente de validation DCGFL,
            // mais le CDC pose le tag des la demande anticipee).
            $this->tagService->addTag(
                $vehicle,
                VehicleTagService::TAG_RENEWAL_PROGRAM,
                "Demande hors budget {$request->request_number} (renouvellement anticipe)"
            );

            // Audit log.
            $this->audit->log(
                action: 'renewal.early_requested',
                entityType: 'OutOfBudgetRequest',
                entityId: $request->id,
                userId: $userId,
                source: 'web',
            );

            // Lot 6 F02 : notification aux DCGFL (apres commit via afterCommit).
            // Ecriture directe dans la table `notifications` custom pour ne pas
            // dependre du queue worker (Phase2Notification implemente ShouldQueue).
            // Meme pattern que RenewalDueAlert et OutOfBudgetWorkflowService.
            DB::afterCommit(function () use ($request) {
                try {
                    $recipients = User::role(['agent_dcgfl', 'validateur_dcgfl'])->get();
                    if ($recipients->isEmpty()) {
                        Log::warning('[Lot 6 F02] Aucun destinataire DCGFL trouve pour EarlyRenewalRequested.', [
                            'request_id' => $request->id,
                        ]);
                        return;
                    }
                    $vehicle = $request->replacedVehicle;
                    $vehicleLabel = $vehicle?->registration_number
                        ?? $vehicle?->chassis_number
                        ?? ($vehicle?->id ? 'vehicule ' . $vehicle->id : 'vehicule inconnu');
                    $title = "Validation DCGFL requise : {$request->request_number}";
                    $body = "Une demande de renouvellement anticipe a ete soumise pour le vehicule {$vehicleLabel} "
                        . "(demande {$request->request_number}). La validation DCGFL est obligatoire (RG-F02-06, CT-F02-03).";
                    $now = now();
                    $rows = $recipients->map(fn ($u) => [
                        'id'         => (string) \Illuminate\Support\Str::uuid7(),
                        'user_id'    => $u->id,
                        'type'       => 'f02.early_renewal_requested',
                        'title'      => $title,
                        'message'    => $body,
                        'data'       => json_encode([
                            'request_id'     => $request->id,
                            'request_number' => $request->request_number,
                            'need_type'      => $request->need_type,
                            'motif'          => $request->motif,
                            'url'            => url("/f03/{$request->id}"),
                        ]),
                        'read_at'    => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();
                    DB::table('notifications')->insert($rows);
                } catch (\Throwable $e) {
                    Log::error('[Lot 6 F02] Echec envoi EarlyRenewalRequested', [
                        'request_id' => $request->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            });

            return $request;
        });
    }

    protected function nextOutOfBudgetNumber(): string
    {
        $year = date('Y');
        $prefix = "HB-{$year}-";

        return DB::transaction(function () use ($prefix, $year) {
            $last = OutOfBudgetRequest::query()
                ->where('request_number', 'like', $prefix . '%')
                ->orderByDesc('request_number')
                ->lockForUpdate()
                ->first();

            $num = $last ? ((int) substr($last->request_number, strlen($prefix))) + 1 : 1;
            return sprintf('HB-%s-%04d', $year, $num);
        });
    }
}
