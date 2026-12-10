<?php

namespace App\Domain\VehicleGrid\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F41 - Modele de vehicule autorise dans la grille.
 * Code permanent : jamais reutilise, meme si inactive (RG-F41-07).
 */
class GridModel extends Model
{
    use HasUuids;

    protected $fillable = [
        'grid_id',
        'code',
        'nature',
        'category_code',
        'usage',
        'brand',
        'model',
        'version',
        'technical_specs',
        'options',
        'reference_price',
        'price_date',
        'dealer_ids',
        'warranty_duration_months',
        'warranty_km',
        'delivery_lead_weeks',
        'attachments',
        'replaces_model_id',
        'substitution_motif',
        'status',
        'activated_at',
        'activated_by',
        'inactivated_at',
        'inactivated_by',
        'inactivation_motif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'technical_specs' => 'array',
            'options' => 'array',
            'dealer_ids' => 'array',
            'attachments' => 'array',
            'reference_price' => 'decimal:2',
            'price_date' => 'date',
            'activated_at' => 'datetime',
            'inactivated_at' => 'date',
        ];
    }

    public const STATUSES = ['draft', 'active', 'inactive'];
    public const NATURES = ['Vehicule', 'Moto'];

    public function grid(): BelongsTo
    {
        return $this->belongsTo(Grid::class, 'grid_id');
    }

    public function replacedModel(): BelongsTo
    {
        return $this->belongsTo(GridModel::class, 'replaces_model_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * RG-F41-04 / RG-F41-09 / CT-F41-06 : modeles proposables aux fonctionnalites
     * en aval (F01, F03, F04, F05).
     * Filtre : statut 'active' ET rattache a une grille 'validated'.
     */
    public function scopeSelectableForDownstream(Builder $query): Builder
    {
        return $query
            ->where('status', 'active')
            ->whereHas('grid', fn ($q) => $q->where('status', 'validated'));
    }
}
