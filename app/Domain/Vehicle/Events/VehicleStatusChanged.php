<?php

namespace App\Domain\Vehicle\Events;

use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event emis lors d'un changement de statut vehicule.
 * Permet le hook de notifications (RG-F07, RG-F08, RG-F13...).
 */
class VehicleStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Vehicle $vehicle,
        public readonly ?string $fromStatus,
        public readonly string $toStatus,
        public readonly array $context = [],
        public readonly ?string $changedBy = null
    ) {
    }
}
