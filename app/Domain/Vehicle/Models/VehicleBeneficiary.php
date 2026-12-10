<?php

namespace App\Domain\Vehicle\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Beneficiaire d'un vehicule (agent au sens metier).
 * Memes regles que VehicleDriver — un par vehicule (is_primary=true), max 7 chars sur matricule.
 */
class VehicleBeneficiary extends Model
{
    use HasUuids;

    protected $fillable = [
        'vehicle_id',
        'direction',
        'matricule',
        'driver_license',
        'is_primary',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
