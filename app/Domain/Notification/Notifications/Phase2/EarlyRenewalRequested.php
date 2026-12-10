<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;

/**
 * Lot 6 F02 - RG-F02-06 : notification envoyee au DCGFL lorsqu'une demande
 * de renouvellement anticipe est creee / soumise (validation obligatoire).
 * Destinataires : agents DCGFL + validateurs DCGFL.
 */
class EarlyRenewalRequested extends Phase2Notification
{
    public function __construct(
        public readonly OutOfBudgetRequest $request,
    ) {
    }

    protected function title(): string
    {
        return "Validation DCGFL requise : {$this->request->request_number}";
    }

    protected function body(): string
    {
        $vehicle = $this->request->replacedVehicle;
        $vehicleLabel = $vehicle?->registration_number
            ?? $vehicle?->chassis_number
            ?? ($vehicle?->id ? 'vehicule ' . $vehicle->id : 'vehicule inconnu');

        return "Une demande de renouvellement anticipe a ete soumise pour le vehicule {$vehicleLabel} "
            . "(demande {$this->request->request_number}). "
            . "La validation DCGFL est obligatoire (RG-F02-06, CT-F02-03).";
    }

    protected function actionUrl(): ?string
    {
        return url("/f03/{$this->request->id}");
    }

    protected function payload(): array
    {
        return [
            'request_id'     => $this->request->id,
            'request_number' => $this->request->request_number,
            'need_type'      => $this->request->need_type,
            'motif'          => $this->request->motif,
        ];
    }
}
