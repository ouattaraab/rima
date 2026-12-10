<?php

namespace App\Domain\VehicleGrid\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F41 - Version de la grille des vehicules autorises.
 */
class Grid extends Model
{
    use HasUuids;

    protected $table = 'vehicle_grids';

    protected $fillable = [
        'version',
        'status',
        'effective_from',
        'submitted_by',
        'submitted_at',
        'validated_by',
        'validated_at',
        'rejected_by',
        'rejected_at',
        'rejection_motif',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public const STATUSES = ['revision', 'submitted', 'validated', 'archived'];

    public function models(): HasMany
    {
        return $this->hasMany(GridModel::class, 'grid_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function isEditable(): bool
    {
        return $this->status === 'revision';
    }

    public function isSubmittable(): bool
    {
        return $this->status === 'revision' && $this->models()->count() > 0;
    }

    public function isValidatable(): bool
    {
        return $this->status === 'submitted';
    }
}
