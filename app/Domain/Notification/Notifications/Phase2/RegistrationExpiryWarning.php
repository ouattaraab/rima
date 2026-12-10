<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Registration;

class RegistrationExpiryWarning extends Phase2Notification
{
    public function __construct(
        public readonly Registration $registration,
        public readonly int $daysRemaining
    ) {
    }

    protected function title(): string
    {
        return 'Plaque provisoire expire bientôt';
    }

    protected function body(): string
    {
        $end = optional($this->registration->validity_end)->format('d/m/Y') ?? 'date inconnue';
        return "La plaque provisoire {$this->registration->number} expire dans {$this->daysRemaining} jour(s) ({$end}). Préparez l'immatriculation définitive.";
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
            'days_remaining' => $this->daysRemaining,
        ];
    }
}
