<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Registration;

/**
 * F08 RG-F08-04 : notification à l'enregistrement de l'immatriculation définitive.
 * Destinataires CDC : DBCG + DAS + DFC + DLA (télématique/suivi).
 */
class RegistrationDefinitiveRegistered extends Phase2Notification
{
    public function __construct(public readonly Registration $registration)
    {
    }

    protected function title(): string
    {
        return 'Immatriculation définitive enregistrée';
    }

    protected function body(): string
    {
        $chassis = $this->registration->vehicle?->chassis_number ?? 'châssis inconnu';
        $posted = optional($this->registration->posted_date)->format('d/m/Y') ?? '—';
        return "Véhicule {$chassis} : immatriculation définitive {$this->registration->number} enregistrée (pose plaques : {$posted}). Répercussion attendue en assurance / télématique / carburant / immobilisations.";
    }

    protected function actionUrl(): ?string
    {
        return url("/f08/{$this->registration->id}");
    }

    protected function payload(): array
    {
        return [
            'registration_id' => $this->registration->id,
            'vehicle_id' => $this->registration->vehicle_id,
            'number' => $this->registration->number,
            'posted_date' => optional($this->registration->posted_date)->toDateString(),
        ];
    }
}
