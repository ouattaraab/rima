<?php

namespace App\Domain\Referential\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F42 - Valeur d'un referentiel avec dates d'effet (versionnage temporel).
 * Jamais de UPDATE destructif : une modification cree un nouvel enregistrement
 * avec un nouveau effective_from et clot le precedent via effective_to.
 */
class ReferentialValue extends Model
{
    use HasUuids;

    protected $fillable = [
        'referential_id',
        'code',
        'label',
        'value_json',
        'scope_json',
        'owner_metier',
        'value_type',
        'unit',
        'status',
        'effective_from',
        'effective_to',
        'motif',
        'justificatif_path',
        'created_by',
        'inactivated_by',
        'inactivated_at',
    ];

    protected function casts(): array
    {
        return [
            'value_json' => 'array',
            'scope_json' => 'array',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'inactivated_at' => 'datetime',
        ];
    }

    public const VALUE_TYPES = ['text', 'number', 'amount', 'duration', 'date', 'list', 'boolean'];
    public const UNITS = [null, 'jours', 'mois', 'annees', 'heures', 'km', 'FCFA', 'EUR', 'USD', 'pct', 'unites'];

    public const STATUSES = ['draft', 'scheduled', 'active', 'expired', 'inactive'];

    public function referential(): BelongsTo
    {
        return $this->belongsTo(Referential::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ReferentialValueVersion::class);
    }

    public function isEffectiveAt(\DateTimeInterface $date): bool
    {
        $from = $this->effective_from;
        $to = $this->effective_to;
        if ($from === null || $from > $date) {
            return false;
        }
        if ($to !== null && $to < $date) {
            return false;
        }
        return $this->status === 'active' || $this->status === 'scheduled';
    }
}
