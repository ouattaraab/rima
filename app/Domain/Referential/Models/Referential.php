<?php

namespace App\Domain\Referential\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F42 - Catalogue des referentiels versionnes (Phase 2).
 * Ne pas confondre avec les anciens referentiels (Brand, Direction, ...)
 * qui restent inchanges dans ce meme namespace.
 */
class Referential extends Model
{
    use HasUuids;

    protected $fillable = [
        'code',
        'family',
        'label',
        'description',
        'owner_direction',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public const FAMILIES = ['ORG', 'VEH', 'STA', 'BUD', 'PAR', 'MOT', 'PRM', 'RGL'];

    public function values(): HasMany
    {
        return $this->hasMany(ReferentialValue::class);
    }

    public function activeValues(): HasMany
    {
        return $this->hasMany(ReferentialValue::class)->where('status', 'active');
    }
}
