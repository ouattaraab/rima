<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Registration;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehicleHistory;
use App\Providers\Phase2NotificationServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F08 — Immatriculation provisoire et définitive.
 * Implémente les 4 RG, 5 CT et 2 notifications CDC Phase 2.
 */
class RegistrationService
{
    public function __construct(private PrmResolver $prm)
    {
    }

    /**
     * RG-F08-01 : création provisoire (séparée de la définitive, jamais écrasée).
     */
    public function createProvisional(Vehicle $vehicle, array $data): Registration
    {
        return DB::transaction(function () use ($vehicle, $data) {
            $this->assertNumberUnique($data['number'], 'provisional');

            $registration = Registration::create([
                'vehicle_id' => $vehicle->id,
                'type' => 'provisional',
                'number' => $data['number'],
                'issue_date' => $data['issue_date'],
                'validity_start' => $data['validity_start'] ?? $data['issue_date'],
                'validity_end' => $data['validity_end'],
                'document_path' => $data['document_path'] ?? null,
                'admin_reference' => $data['admin_reference'] ?? null,
                'posted_date' => $data['posted_date'] ?? null,
                'workflow_status' => Registration::STATUS_PROVISIONAL_ACTIVE,
                'created_by' => Auth::id(),
            ]);

            // RG-F08-03 : sync vehicle pour recherche F02 et F09
            $vehicle->forceFill([
                'temporary_registration' => $data['number'],
            ])->save();

            $this->logHistory($vehicle, 'F08_PROVISIONAL_CREATED', [
                'number' => $data['number'],
                'validity_end' => $data['validity_end'],
            ]);

            return $registration;
        });
    }

    /**
     * RG-F08-02 : création définitive avec carte grise + pose plaques.
     * Statut initial = pending_dbcg (attente contrôle DBCG).
     * CT-F08-04 : si écart châssis → bloquant.
     */
    public function createDefinitive(Vehicle $vehicle, array $data): Registration
    {
        return DB::transaction(function () use ($vehicle, $data) {
            $this->assertNumberUnique($data['number'], 'definitive');

            $expectedChassis = $vehicle->chassis_number ?? null;
            $providedChassis = $data['chassis_number'] ?? null;
            $discrepancy = $expectedChassis && $providedChassis && strtoupper(trim($expectedChassis)) !== strtoupper(trim($providedChassis));

            // CT-F08-04 bloquant : rejet immédiat si châssis de la carte grise ne correspond pas
            if ($discrepancy) {
                throw new RuntimeException(sprintf(
                    'CT-F08-04 : le châssis de la carte grise (%s) ne correspond pas au châssis PRIMA (%s). Corrigez le numéro ou joignez la carte grise conforme.',
                    $providedChassis,
                    $expectedChassis
                ));
            }

            $registration = Registration::create([
                'vehicle_id' => $vehicle->id,
                'type' => 'definitive',
                'number' => $data['number'],
                'issue_date' => $data['issue_date'],
                'document_path' => $data['document_path'] ?? null,
                'admin_reference' => $data['admin_reference'] ?? null,
                'posted_date' => $data['posted_date'] ?? null,
                'chassis_discrepancy_flag' => false,
                'chassis_discrepancy_notes' => null,
                'verified_by_dbcg' => false,
                'workflow_status' => Registration::STATUS_PENDING_DBCG,
                'created_by' => Auth::id(),
            ]);

            $this->logHistory($vehicle, 'F08_DEFINITIVE_CREATED', [
                'number' => $data['number'],
                'posted_date' => $data['posted_date'] ?? null,
            ]);

            // Notification "en attente DBCG" aux validateurs DBCG
            Phase2NotificationServiceProvider::writeDbNotifications(
                roles: ['validateur_dbcg', 'agent_dbcg'],
                type: 'f08.definitive_pending_verification',
                title: 'Immatriculation définitive à vérifier',
                body: "Immatriculation {$registration->number} enregistrée pour le véhicule {$expectedChassis} — vérification DBCG attendue.",
                data: [
                    'registration_id' => $registration->id,
                    'vehicle_id' => $vehicle->id,
                    'number' => $registration->number,
                    'url' => url("/f08/{$registration->id}/verify"),
                ],
            );

            return $registration;
        });
    }

    /**
     * Vérification DBCG (3 contrôles CDC : châssis, code équipement, immobilisation).
     * Si tout OK : workflow_status = verified + sync vehicle + notification 4 acteurs (RG-F08-04).
     * Si rejet : workflow_status = rejected_by_dbcg + notification DLA.
     */
    public function verifyByDbcg(Registration $registration, array $data): Registration
    {
        if ($registration->type !== 'definitive') {
            throw new RuntimeException('Seules les immatriculations définitives sont vérifiables par DBCG.');
        }

        return DB::transaction(function () use ($registration, $data) {
            $chassisMatch = (bool) ($data['chassis_match'] ?? true);
            $equipmentMatch = (bool) ($data['equipment_code_match'] ?? true);
            $immobilisationMatch = (bool) ($data['immobilisation_number_match'] ?? true);
            $allMatch = $chassisMatch && $equipmentMatch && $immobilisationMatch;

            if (!$allMatch) {
                $reasons = [];
                if (!$chassisMatch) {
                    $reasons[] = 'châssis ≠';
                }
                if (!$equipmentMatch) {
                    $reasons[] = 'code équipement ≠';
                }
                if (!$immobilisationMatch) {
                    $reasons[] = 'n° immobilisation ≠';
                }
                $motifTechnique = implode(', ', $reasons);
                $motif = trim(($data['chassis_discrepancy_notes'] ?? '') . ' [' . $motifTechnique . ']');

                $registration->update([
                    'verified_by_dbcg' => false,
                    'chassis_discrepancy_flag' => !$chassisMatch,
                    'equipment_code_match' => $equipmentMatch,
                    'immobilisation_number_match' => $immobilisationMatch,
                    'chassis_discrepancy_notes' => $data['chassis_discrepancy_notes'] ?? null,
                    'workflow_status' => Registration::STATUS_REJECTED_BY_DBCG,
                    'rejection_reason' => $motif,
                    'rejected_at' => now(),
                    'rejected_by' => Auth::id(),
                ]);

                $this->logHistory($registration->vehicle, 'F08_DEFINITIVE_REJECTED', [
                    'number' => $registration->number,
                    'reason' => $motif,
                ]);

                $this->notifyRejection($registration->fresh(), $motif);
                return $registration->fresh();
            }

            // Toutes les comparaisons OK → validation finale
            $registration->update([
                'verified_by_dbcg' => true,
                'verified_at' => now(),
                'verified_by' => Auth::id(),
                'chassis_discrepancy_flag' => false,
                'equipment_code_match' => true,
                'immobilisation_number_match' => true,
                'chassis_discrepancy_notes' => $data['chassis_discrepancy_notes'] ?? null,
                'workflow_status' => Registration::STATUS_VERIFIED,
                'rejection_reason' => null,
                'rejected_at' => null,
                'rejected_by' => null,
            ]);

            // RG-F08-03 sync vehicle : plaque définitive enregistrée
            $registration->vehicle->forceFill([
                'registration_number' => $registration->number,
            ])->save();

            $this->logHistory($registration->vehicle, 'F08_DEFINITIVE_VERIFIED', [
                'number' => $registration->number,
                'by' => Auth::id(),
            ]);

            // RG-F08-04 : notification des 4 acteurs CDC (répercussion cross-SI)
            $this->notifyDefinitiveRegistered($registration->fresh());

            return $registration->fresh();
        });
    }

    public function update(Registration $registration, array $data): Registration
    {
        $registration->update($data);
        return $registration->fresh();
    }

    /**
     * CT-F08-05 : provisoires qui vont expirer d'ici PRM-09 jours.
     */
    public function expiringProvisionals(?int $daysAhead = null): \Illuminate\Support\Collection
    {
        $daysAhead = $daysAhead ?? $this->prm->provisionalRegistrationAlertDays();
        $limit = CarbonImmutable::today()->addDays($daysAhead);

        return Registration::query()
            ->where('type', 'provisional')
            ->whereNotNull('validity_end')
            ->whereDate('validity_end', '<=', $limit)
            ->whereDate('validity_end', '>=', CarbonImmutable::today())
            ->orderBy('validity_end')
            ->get();
    }

    public function definitivesPendingVerification(): \Illuminate\Support\Collection
    {
        return Registration::query()
            ->where('type', 'definitive')
            ->where('workflow_status', Registration::STATUS_PENDING_DBCG)
            ->orderBy('created_at')
            ->get();
    }

    public function rejectedByDbcg(): \Illuminate\Support\Collection
    {
        return Registration::query()
            ->where('workflow_status', Registration::STATUS_REJECTED_BY_DBCG)
            ->orderBy('rejected_at', 'desc')
            ->get();
    }

    // ------------------------------------------------------------------------
    // Internes
    // ------------------------------------------------------------------------

    /**
     * CT-F08-02 : unicité DB + check applicatif de sécurité.
     * Unicité portée uniquement sur (type, number) côté DB.
     */
    private function assertNumberUnique(string $number, string $type): void
    {
        $exists = Registration::where('type', $type)->where('number', $number)->exists();
        if ($exists) {
            throw new RuntimeException("CT-F08-02 : le numéro {$number} est déjà utilisé pour une immatriculation {$type}.");
        }
    }

    private function logHistory(?Vehicle $vehicle, string $event, array $details): void
    {
        if (!$vehicle) {
            return;
        }

        try {
            VehicleHistory::create([
                'vehicle_id' => $vehicle->id,
                'action' => $event,
                'changed_by' => Auth::id() ?: $vehicle->id,
                'new_values' => $details,
                'comment' => $event,
            ]);
        } catch (\Throwable $e) {
            // Non bloquant : la traçabilité ne doit pas casser le flux CDC
        }
    }

    /**
     * RG-F08-04 : notification 4 acteurs (DBCG, DAS/assurance, DFC/immobilisations, DLA/télématique).
     */
    private function notifyDefinitiveRegistered(Registration $registration): void
    {
        $chassis = $registration->vehicle?->chassis_number ?? 'inconnu';

        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['validateur_dbcg', 'agent_dbcg', 'agent_dfc', 'validateur_dfc', 'agent_dla', 'validateur_dla'],
            type: 'f08.definitive_registered',
            title: 'Immatriculation définitive enregistrée',
            body: "Véhicule {$chassis} : immatriculation {$registration->number} validée par DBCG. Répercussion attendue en assurance (DAS), télématique (DLA), carburant (DBCG) et immobilisations (DFC).",
            data: [
                'registration_id' => $registration->id,
                'vehicle_id' => $registration->vehicle_id,
                'number' => $registration->number,
                'url' => url("/f08/{$registration->id}"),
            ],
        );
    }

    private function notifyRejection(Registration $registration, string $reason): void
    {
        $chassis = $registration->vehicle?->chassis_number ?? 'inconnu';

        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['agent_dla', 'validateur_dla'],
            type: 'f08.definitive_rejected',
            title: 'Immatriculation définitive rejetée par DBCG',
            body: "Véhicule {$chassis} : immatriculation {$registration->number} rejetée. Motif : {$reason}",
            data: [
                'registration_id' => $registration->id,
                'vehicle_id' => $registration->vehicle_id,
                'number' => $registration->number,
                'reason' => $reason,
                'url' => url("/f08/{$registration->id}/edit"),
            ],
        );
    }
}
