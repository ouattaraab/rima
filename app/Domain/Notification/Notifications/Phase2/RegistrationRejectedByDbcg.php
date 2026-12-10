<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Registration;

/**
 * F08 CT-F08-04 : rejet DBCG → notification au DLA avec motif pour correction.
 */
class RegistrationRejectedByDbcg extends Phase2Notification
{
    public function __construct(
        public readonly Registration $registration,
        public readonly string $reason
    ) {
    }

    protected function title(): string
    {
        return 'Immatriculation rejetée par DBCG';
    }

    protected function body(): string
    {
        return "L'immatriculation définitive {$this->registration->number} a été rejetée par la DBCG. Motif : {$this->reason}. Merci de corriger le numéro ou de joindre une carte grise conforme.";
    }

    protected function actionUrl(): ?string
    {
        return url("/f08/{$this->registration->id}/edit");
    }

    protected function payload(): array
    {
        return [
            'registration_id' => $this->registration->id,
            'vehicle_id' => $this->registration->vehicle_id,
            'reason' => $this->reason,
        ];
    }
}
