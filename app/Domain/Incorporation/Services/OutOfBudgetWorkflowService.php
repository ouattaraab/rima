<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\User\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * F03 - Workflow en 2 etapes (DBCG + DCGFL) des demandes hors budget.
 *
 * Conforme BPMN CDC Phase 2 v1.0 p.26 : apres validation du Validateur DBCG,
 * la demande est systematiquement transmise au DCGFL pour decision. Chaque
 * etape dispose des 4 memes decisions : Valider, Rejeter, Reporter, Demander
 * un complement (le motif est obligatoire sauf pour la validation).
 *
 * Etats effectifs (enum table) : draft, submitted, complement_requested, reported, validated, rejected.
 * - submitted avec dbcg_decision_date=null : attend decision Validateur DBCG.
 * - validated avec dcgfl_decision_date=null : attend decision DCGFL.
 * - validated avec dcgfl_decision_date!=null : workflow termine, program_line creee.
 * L'annulation utilise 'rejected' avec motif prefixe [ANNULATION DEMANDEUR].
 */
class OutOfBudgetWorkflowService
{
    public function __construct(
        protected EquipmentCodeGenerator $codeGenerator,
    ) {
    }

    public function nextRequestNumber(): string
    {
        $year = now()->year;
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

    /**
     * Cree une demande hors budget en etat draft.
     */
    public function create(array $data, User $creator, array $attachments = []): OutOfBudgetRequest
    {
        return DB::transaction(function () use ($data, $creator, $attachments) {
            $request = OutOfBudgetRequest::create(array_merge($data, [
                'request_number' => $this->nextRequestNumber(),
                'state' => 'draft',
                'created_by' => $creator->id,
            ]));

            foreach ($attachments as $item) {
                $this->storeAttachment($request, $item['type'] ?? 'autre', $item['file'], $creator);
            }

            return $request;
        });
    }

    /**
     * Transition draft|complement_requested -> submitted (ou -> validated si le complement
     * venait du DCGFL, pour renvoyer directement a l'etape 2 du BPMN sans reposer la
     * decision du Validateur DBCG).
     */
    public function submit(OutOfBudgetRequest $request): OutOfBudgetRequest
    {
        if (!in_array($request->state, ['draft', 'complement_requested'], true)) {
            throw new RuntimeException("Impossible de soumettre une demande en etat {$request->state}.");
        }
        if ($request->attachments()->count() === 0) {
            throw new RuntimeException('Au moins une piece jointe signee est obligatoire (CT-F03-02).');
        }

        // RG-F03-03 / CT-F03-01 : controle des pieces obligatoires selon nature + motif.
        $required = OutOfBudgetRequest::requiredAttachmentTypes(
            (string) $request->need_type,
            (string) $request->motif,
        );
        $presentTypes = $request->attachments()->pluck('type')->unique()->all();
        $missing = array_values(array_diff($required, $presentTypes));
        if (!empty($missing)) {
            $labels = array_map(
                fn (string $t) => OutOfBudgetAttachment::ATTACHMENT_TYPES[$t] ?? $t,
                $missing,
            );
            throw new RuntimeException(
                'Pièces obligatoires manquantes (CT-F03-01) : ' . implode(', ', $labels) . '.'
            );
        }

        // Routage BPMN : si le complement venait du DCGFL, on repart a l'etape DCGFL
        // (la DBCG avait deja valide). Sinon on repart au validateur DBCG.
        $goStraightToDcgfl = $request->state === 'complement_requested'
            && $request->complement_requested_by_role === 'dcgfl'
            && $request->dbcg_decision_date !== null;

        $request->update([
            'state' => $goStraightToDcgfl ? 'validated' : 'submitted',
            'submission_date' => now(),
            'complement_requested_by_role' => null,
        ]);
        return $request->refresh();
    }

    /**
     * Validateur DBCG valide (submitted -> validated, en attente DCGFL).
     * Per BPMN F03 p.26 : la program_line n'est jamais creee a cette etape ;
     * la demande est systematiquement transmise au DCGFL pour decision.
     */
    public function validateByDbcg(OutOfBudgetRequest $request, User $decider, string $motif): OutOfBudgetRequest
    {
        if ($request->state !== 'submitted') {
            throw new RuntimeException("Validation DBCG impossible sur demande en etat {$request->state}.");
        }
        $request->update([
            'state' => 'validated',
            'dbcg_decision_date' => now(),
            'dbcg_decision_by' => $decider->id,
            'dbcg_decision_motif' => $motif,
        ]);

        return $request->refresh();
    }

    /**
     * DCGFL valide (etape 2 BPMN). Cree la program_line et notifie la DLA.
     * Cf. CDC RG-F03-04 : DCGFL est inconditionnel.
     */
    public function validateByDcgfl(OutOfBudgetRequest $request, User $decider, string $motif): OutOfBudgetRequest
    {
        $this->ensureAwaitingDcgflDecision($request, 'Co-validation DCGFL');

        $request->update([
            'dcgfl_decision_date' => now(),
            'dcgfl_decision_by' => $decider->id,
            'dcgfl_decision_motif' => $motif,
        ]);

        $this->createProgramLineFromRequest($request, $decider);

        // F02 Lot 6 : notification DBCG apres decision DCGFL sur renouvellement anticipe.
        if ($request->need_type === 'renouvellement_anticipe') {
            $this->notifyDbcgOfDcgflDecision($request->fresh(), 'validated', $motif);
        }

        return $request->refresh();
    }

    /**
     * DCGFL rejette (etape 2 BPMN). RG-F03-09 : terminal, lecture seule.
     */
    public function rejectByDcgfl(OutOfBudgetRequest $request, User $decider, string $motif): OutOfBudgetRequest
    {
        $this->ensureAwaitingDcgflDecision($request, 'Rejet DCGFL');

        $request->update([
            'state' => 'rejected',
            'dcgfl_decision_date' => now(),
            'dcgfl_decision_by' => $decider->id,
            'dcgfl_decision_motif' => $motif,
        ]);

        if ($request->need_type === 'renouvellement_anticipe') {
            $this->notifyDbcgOfDcgflDecision($request->fresh(), 'rejected', $motif);
        }

        return $request->refresh();
    }

    /**
     * DCGFL reporte (etape 2 BPMN) : etat reported + date de reexamen obligatoire.
     */
    public function reportByDcgfl(OutOfBudgetRequest $request, User $decider, string $motif, string $reexaminationDate): OutOfBudgetRequest
    {
        $this->ensureAwaitingDcgflDecision($request, 'Report DCGFL');

        $request->update([
            'state' => 'reported',
            'dcgfl_decision_date' => now(),
            'dcgfl_decision_by' => $decider->id,
            'dcgfl_decision_motif' => $motif,
            'reexamination_date' => $reexaminationDate,
        ]);

        if ($request->need_type === 'renouvellement_anticipe') {
            $this->notifyDbcgOfDcgflDecision($request->fresh(), 'reported', $motif);
        }

        return $request->refresh();
    }

    /**
     * DCGFL demande des complements (etape 2 BPMN). Repart chez le gestionnaire DBCG
     * qui re-soumettra ; apres resoumission, la demande revient directement a l'etape DCGFL
     * (via la logique de submit()), sans repasser par le Validateur DBCG.
     */
    public function requestComplementByDcgfl(OutOfBudgetRequest $request, User $decider, string $notes): OutOfBudgetRequest
    {
        $this->ensureAwaitingDcgflDecision($request, 'Demande de complement DCGFL');

        $request->update([
            'state' => 'complement_requested',
            'dcgfl_decision_by' => $decider->id,
            'dbcg_availability_notes' => $notes,
            'complement_requested_by_role' => 'dcgfl',
        ]);

        return $request->refresh();
    }

    /**
     * CDC RG-F03-04 + BPMN F03 p.26 : la co-validation DCGFL est INCONDITIONNELLE.
     * Methode conservee pour compatibilite avec les vues/controllers qui l'appelaient.
     * @deprecated Le DCGFL doit toujours statuer apres validation DBCG.
     */
    public function requiresDcgflCoValidation(OutOfBudgetRequest $request): bool
    {
        return true;
    }

    protected function ensureAwaitingDcgflDecision(OutOfBudgetRequest $request, string $action): void
    {
        if ($request->state !== 'validated') {
            throw new RuntimeException("{$action} impossible sur demande en etat {$request->state}.");
        }
        if ($request->dbcg_decision_date === null) {
            throw new RuntimeException("{$action} impossible : validation DBCG manquante.");
        }
        if ($request->dcgfl_decision_date !== null) {
            throw new RuntimeException("{$action} impossible : DCGFL a deja statue sur cette demande.");
        }
    }

    /**
     * F02 Lot 6 : notification DBCG apres decision DCGFL.
     * Ecriture directe dans la table `notifications` custom (meme mecanique que
     * les notifications F01, cf. ProgramController@validate), pour que les
     * cloches in-app se mettent a jour sans dependre du queue worker.
     */
    protected function notifyDbcgOfDcgflDecision(OutOfBudgetRequest $request, string $decision, ?string $motif): void
    {
        DB::afterCommit(function () use ($request, $decision, $motif) {
            try {
                $recipients = User::role(['agent_dbcg', 'validateur_dbcg'])->get();
                if ($recipients->isEmpty()) {
                    Log::warning('[F02 Lot 6] Aucun destinataire DBCG pour DcgflDecisionRendered.', [
                        'request_id' => $request->id,
                    ]);
                    return;
                }
                $label = match ($decision) {
                    'validated' => 'validee',
                    'rejected'  => 'rejetee',
                    'reported'  => 'reportee',
                    default     => $decision,
                };
                $title = "Decision DCGFL {$label} : {$request->request_number}";
                $body = "La demande {$request->request_number} a ete {$label} par la DCGFL."
                    . ($motif ? " Motif : {$motif}." : '');
                $now = now();
                $rows = $recipients->map(fn ($u) => [
                    'id'         => (string) Str::uuid7(),
                    'user_id'    => $u->id,
                    'type'       => 'f02.dcgfl_decision_rendered',
                    'title'      => $title,
                    'message'    => $body,
                    'data'       => json_encode([
                        'request_id'     => $request->id,
                        'request_number' => $request->request_number,
                        'decision'       => $decision,
                        'motif'          => $motif,
                        'url'            => url("/f03/{$request->id}"),
                    ]),
                    'read_at'    => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                DB::table('notifications')->insert($rows);
            } catch (\Throwable $e) {
                Log::error('[F02 Lot 6] Echec envoi DcgflDecisionRendered', [
                    'request_id' => $request->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        });
    }

    /** DBCG reporte (submitted -> reported) avec date de reexamen obligatoire. RG-F03-09. */
    public function report(OutOfBudgetRequest $request, User $decider, string $motif, string $reexaminationDate): OutOfBudgetRequest
    {
        if ($request->state !== 'submitted') {
            throw new RuntimeException("Report impossible sur demande en etat {$request->state}.");
        }
        $request->update([
            'state' => 'reported',
            'dbcg_decision_date' => now(),
            'dbcg_decision_by' => $decider->id,
            'dbcg_decision_motif' => $motif,
            'reexamination_date' => $reexaminationDate,
        ]);
        return $request->refresh();
    }

    /** DBCG rejette (submitted -> rejected). RG-F03-09 : terminal, lecture seule. */
    public function reject(OutOfBudgetRequest $request, User $decider, string $motif): OutOfBudgetRequest
    {
        if ($request->state !== 'submitted') {
            throw new RuntimeException("Rejet impossible sur demande en etat {$request->state}.");
        }
        $request->update([
            'state' => 'rejected',
            'dbcg_decision_date' => now(),
            'dbcg_decision_by' => $decider->id,
            'dbcg_decision_motif' => $motif,
        ]);
        return $request->refresh();
    }

    /** DBCG demande des complements (submitted -> complement_requested). */
    public function requestComplement(OutOfBudgetRequest $request, User $decider, string $notes): OutOfBudgetRequest
    {
        if ($request->state !== 'submitted') {
            throw new RuntimeException("Demande de complement impossible sur demande en etat {$request->state}.");
        }
        $request->update([
            'state' => 'complement_requested',
            'dbcg_decision_date' => now(),
            'dbcg_decision_by' => $decider->id,
            'dbcg_availability_notes' => $notes,
            'complement_requested_by_role' => 'dbcg',
        ]);
        return $request->refresh();
    }

    /** Annulation par le demandeur (uniquement draft, complement_requested ou submitted). */
    public function cancel(OutOfBudgetRequest $request, User $actor, string $motif): OutOfBudgetRequest
    {
        if (!in_array($request->state, ['draft', 'submitted', 'complement_requested'], true)) {
            throw new RuntimeException("Annulation impossible sur demande en etat {$request->state}.");
        }
        $request->update([
            'state' => 'rejected',
            'dbcg_decision_date' => now(),
            'dbcg_decision_by' => $actor->id,
            'dbcg_decision_motif' => '[ANNULATION DEMANDEUR] ' . $motif,
        ]);
        return $request->refresh();
    }

    /** RG-F03-09 : remet une demande reportee en submitted si la date de reexamen est atteinte. */
    public function reexamineIfDue(OutOfBudgetRequest $request): bool
    {
        if ($request->state !== 'reported') {
            return false;
        }
        if (!$request->reexamination_date || $request->reexamination_date->isFuture()) {
            return false;
        }
        $request->update([
            'state' => 'submitted',
            'submission_date' => now(),
        ]);
        return true;
    }

    protected function createProgramLineFromRequest(OutOfBudgetRequest $request, User $actor): ProgramLine
    {
        // CT-F03-03 : unicite codes equipements - genere avec anti-collision.
        $equipmentCode = $this->generateUniqueEquipmentCode(
            $request->requesting_direction ?? 'XXX',
            true,
        );

        $line = ProgramLine::create([
            'program_id' => null,
            'origin' => 'out_of_budget',
            'out_of_budget_request_id' => $request->id,
            'nature' => $request->nature,
            'category_code' => $request->category_code,
            'need_type' => $request->need_type === 'renouvellement_anticipe' ? 'renouvellement' : 'extension',
            'contract_type' => null,
            'equipment_code' => $equipmentCode,
            'equipment_code_provisional' => true,
            'beneficiary_matricule' => $request->beneficiary_matricule,
            'beneficiary_pool' => $request->beneficiary_pool,
            'structure_code' => $request->requesting_direction,
            'desired_delivery_date' => $request->desired_delivery_date,
            'quantity' => $request->quantity,
            'unit_budget' => $request->unit_estimate,
            'replaced_vehicle_id' => $request->replaced_vehicle_id,
            'status' => 'planned',
            'created_by' => $actor->id,
        ]);

        // Lot 3 F03 - RG-F03-04 : notifier DLA d'un besoin autorise a traiter en F04 sourcing.
        $this->notifyDlaOfAuthorizedNeed($request);

        return $line;
    }

    /**
     * CT-F03-03 : garantit l'unicite du code equipement.
     * Le generateur provisoire embarque un timestamp 6 chiffres, mais on verifie
     * explicitement contre program_lines pour couvrir tout cas de collision.
     */
    protected function generateUniqueEquipmentCode(string $structureCode, bool $provisional): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $this->codeGenerator->generate($structureCode, $provisional);
            if ($this->codeGenerator->isAvailable($candidate)) {
                return $candidate;
            }
            // Court-circuit du timestamp pour obtenir une valeur differente a la prochaine iteration.
            usleep(10_000);
        }
        throw new RuntimeException(
            'Unicite du code equipement impossible a garantir apres 10 tentatives (CT-F03-03).'
        );
    }

    /**
     * Lot 3 F03 - RG-F03-04 : apres creation de la program_line
     * (co-validation DCGFL), on notifie la DLA que le besoin est a traiter en F04 sourcing.
     */
    protected function notifyDlaOfAuthorizedNeed(OutOfBudgetRequest $request): void
    {
        DB::afterCommit(function () use ($request) {
            try {
                $recipients = User::role(['agent_dla', 'validateur_dla'])->get();
                if ($recipients->isEmpty()) {
                    Log::warning('[F03 Lot 3] Aucun destinataire DLA pour need_authorized_transmitted.', [
                        'request_id' => $request->id,
                    ]);
                    return;
                }
                $now = now();
                $direction = $request->requesting_direction ?: '-';
                $title = "Nouveau besoin autorise : {$request->request_number}";
                $body = "La demande {$request->request_number} de la direction {$direction} est validee. "
                    . "Elle doit etre traitee en F04 sourcing.";
                $rows = $recipients->map(fn ($u) => [
                    'id'         => (string) Str::uuid7(),
                    'user_id'    => $u->id,
                    'type'       => 'f03.need_authorized_transmitted',
                    'title'      => $title,
                    'message'    => $body,
                    'data'       => json_encode([
                        'request_id'     => $request->id,
                        'request_number' => $request->request_number,
                        'direction'      => $direction,
                        'url'            => url("/f03/{$request->id}"),
                    ]),
                    'read_at'    => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                DB::table('notifications')->insert($rows);
            } catch (\Throwable $e) {
                Log::error('[F03 Lot 3] Echec envoi need_authorized_transmitted DLA', [
                    'request_id' => $request->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Enregistre une piece jointe pour une demande hors budget.
     * @param UploadedFile $file
     */
    public function storeAttachment(OutOfBudgetRequest $request, string $type, UploadedFile $file, User $uploader): OutOfBudgetAttachment
    {
        $path = $file->store("out-of-budget/{$request->id}", 'local');
        return OutOfBudgetAttachment::create([
            'request_id' => $request->id,
            'type' => $type,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
        ]);
    }
}
