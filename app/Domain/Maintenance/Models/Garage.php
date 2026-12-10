<?php

namespace App\Domain\Maintenance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Garage extends Model
{
    use HasUuids;

    protected $table = 'garages';

    protected $fillable = [
        'name',
        'type',
        'address',
        'city',
        'phone',
        'email',
        'contact_person',
        'specialties',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'specialties' => 'json',
            'is_active' => 'boolean',
        ];
    }

    // -- Constants -------------------------------------------------------
    public const TYPES = [
        'interne' => 'Interne',
        'externe' => 'Externe',
    ];

    public const SPECIALTIES = [
        'mecanique',
        'carrosserie',
        'electrique',
        'pneus',
        'climatisation',
        'diagnostic',
    ];

    // -- Relations -------------------------------------------------------
    public function maintenanceOrders(): HasMany
    {
        return $this->hasMany(MaintenanceOrder::class);
    }

    // -- Scopes ----------------------------------------------------------
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // -- Accessors -------------------------------------------------------
    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
