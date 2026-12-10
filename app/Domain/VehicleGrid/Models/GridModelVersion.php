<?php

namespace App\Domain\VehicleGrid\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F41 - RG-F41-11 : snapshot historique d'un modele de grille.
 * Alimentee automatiquement par GridModelService lors de create/update/activate/deactivate/substitution.
 */
class GridModelVersion extends Model
{
    use HasUuids;

    protected $fillable = [
        'grid_model_id',
        'version_data',
        'diff',
        'change_type',
        'motif',
        'changed_by',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'version_data' => 'array',
            'diff' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public const CHANGE_TYPES = ['create', 'update', 'activate', 'deactivate', 'substitution'];

    public function gridModel(): BelongsTo
    {
        return $this->belongsTo(GridModel::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
