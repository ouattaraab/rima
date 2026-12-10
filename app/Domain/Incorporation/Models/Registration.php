<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F08 - Immatriculation provisoire ou definitive d'un vehicule.
 */
class Registration extends Model
{
    use HasUuids;

    protected $fillable = [
        'vehicle_id',
        'type',
        'number',
        'issue_date',
        'validity_start',
        'validity_end',
        'document_path',
        'admin_reference',
        'posted_date',
        'verified_by_dbcg',
        'verified_at',
        'verified_by',
        'chassis_discrepancy_flag',
        'chassis_discrepancy_notes',
        'equipment_code_match',
        'immobilisation_number_match',
        'workflow_status',
        'rejection_reason',
        'rejected_at',
        'rejected_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'validity_start' => 'date',
            'validity_end' => 'date',
            'posted_date' => 'date',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'verified_by_dbcg' => 'boolean',
            'chassis_discrepancy_flag' => 'boolean',
            'equipment_code_match' => 'boolean',
            'immobilisation_number_match' => 'boolean',
        ];
    }

    public const TYPES = ['provisional', 'definitive'];

    // Cycle de vie CDC : workflow_status
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PROVISIONAL_ACTIVE = 'provisional_active';
    public const STATUS_PROVISIONAL_EXPIRED = 'provisional_expired';
    public const STATUS_PENDING_DBCG = 'pending_dbcg';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED_BY_DBCG = 'rejected_by_dbcg';

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isExpiringSoon(int $days = 14): bool
    {
        if (!$this->validity_end) {
            return false;
        }
        return $this->validity_end->diffInDays(now()) <= $days;
    }
}
