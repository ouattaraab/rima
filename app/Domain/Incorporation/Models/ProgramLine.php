<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * F01 / F02 / F03 - Ligne individualisee du programme = 1 vehicule a acquerir.
 */
class ProgramLine extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'program_id',
        'origin',
        'out_of_budget_request_id',
        'nature',
        'category_code',
        'need_type',
        'contract_type',
        'equipment_code',
        'equipment_code_provisional',
        'dbcg_immo_code',
        'beneficiary_matricule',
        'beneficiary_pool',
        'structure_code',
        'ci',
        'desired_delivery_date',
        'quarter',
        'quantity',
        'unit_budget',
        'budgeted_model_code',
        'replaced_vehicle_id',
        // Lot 4 F02 : trace du rapprochement / de l'annulation.
        'matched_at',
        'matched_by',
        'unmatched_at',
        'unmatched_by',
        'unmatch_reason',
        'prevision_financing',
        'status',
        'tags',
        'observations',
        'anomaly_flags',
        'early_renewal_justification',
        'dcgfl_validation_date',
        'dcgfl_validator_id',
        'dcgfl_validation_notes',
        'requires_dcgfl_validation',
        'anomaly_documented',
        'anomaly_documentation_note',
        'import_row_number',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'equipment_code_provisional' => 'boolean',
            'beneficiary_pool' => 'boolean',
            'requires_dcgfl_validation' => 'boolean',
            'anomaly_documented' => 'boolean',
            'desired_delivery_date' => 'date',
            'matched_at' => 'datetime',
            'unmatched_at' => 'datetime',
            'dcgfl_validation_date' => 'datetime',
            'unit_budget' => 'decimal:2',
            'envelope' => 'decimal:2',
            'tags' => 'array',
            'anomaly_flags' => 'array',
        ];
    }

    public const STATUSES = [
        'draft',
        'planned',
        'in_preparation',
        'ordered',
        'delivered',
        'in_service',
        'exited',
        'cancelled',
    ];

    public const TAGS = [
        'renouvellement_programme',
        'gage',
        'fonds_propre',
        'en_location_interne',
        'demande_maintenance',
        'sinistre',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function outOfBudgetRequest(): BelongsTo
    {
        return $this->belongsTo(OutOfBudgetRequest::class, 'out_of_budget_request_id');
    }

    public function replacedVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'replaced_vehicle_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sourcing(): HasOne
    {
        return $this->hasOne(Sourcing::class);
    }

    public function orderLine(): HasOne
    {
        return $this->hasOne(OrderLine::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function vehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class, 'program_line_id');
    }

    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags ?? [], true);
    }
}
