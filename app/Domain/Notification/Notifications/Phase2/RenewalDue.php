<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Vehicle\Models\Vehicle;

class RenewalDue extends Phase2Notification
{
    public function __construct(
        public readonly Vehicle $vehicle,
        public readonly int $monthsRemaining
    ) {
    }

    protected function title(): string
    {
        return "Véhicule à renouveler ({$this->monthsRemaining} mois)";
    }

    protected function body(): string
    {
        $date = optional($this->vehicle->theoretical_renewal_date)->format('d/m/Y') ?? 'date inconnue';
        $chassis = $this->vehicle->chassis_number ?? $this->vehicle->id;
        return "Le véhicule {$chassis} atteint son échéance théorique de renouvellement le {$date} (dans {$this->monthsRemaining} mois).";
    }

    protected function actionUrl(): ?string
    {
        return url("/vehicles/{$this->vehicle->id}");
    }

    protected function payload(): array
    {
        return [
            'vehicle_id' => $this->vehicle->id,
            'theoretical_renewal_date' => optional($this->vehicle->theoretical_renewal_date)->toDateString(),
            'months_remaining' => $this->monthsRemaining,
        ];
    }
}
