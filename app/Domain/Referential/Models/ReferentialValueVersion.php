<?php

namespace App\Domain\Referential\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F42 - Snapshot historique d'une valeur de referentiel.
 */
class ReferentialValueVersion extends Model
{
    use HasUuids;

    protected $fillable = [
        'referential_value_id',
        'version_data',
        'changed_by',
        'changed_at',
        'change_type',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'version_data' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function referentialValue(): BelongsTo
    {
        return $this->belongsTo(ReferentialValue::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
