<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F07 - Fiche reception du vehicule.
 */
class Delivery extends Model
{
    use HasUuids;

    protected $table = 'deliveries';

    protected $fillable = [
        'program_line_id',
        'availability_notified_date', 'availability_notified_by',
        'delivery_date', 'delivery_place', 'delivery_bl_number', 'delivery_mileage',
        'received_by',
        'sive_control_done', 'sive_control_date',
        'vehicle_id',
        // Identification
        'chassis_number', 'chassis_readable', 'engine_number',
        'vehicle_version', 'manufacturing_year', 'color_received', 'energy_type',
        'provisional_plate', 'final_plate', 'vehicle_registration_date', 'technical_inspection_date',
        // Caractéristiques
        'fiscal_power', 'transmission_type', 'seats_count', 'ptac_kg', 'payload_kg', 'engine_displacement_cm3',
        // Garantie
        'warranty_months', 'warranty_km',
        // Documents
        'bl_path', 'conformity_certificate_path', 'provisional_reg_doc_path',
        'vignette_path', 'grey_card_path', 'warranty_book_path',
        // Dotation
        'dotation',
        // Assurance
        'insurance_company', 'insurance_policy_number', 'insurance_start_date', 'insurance_end_date',
        // GPS
        'gps_latitude', 'gps_longitude', 'gps_accuracy',
        // Photos F09
        'photos',
        // Conformité & workflow
        'real_characteristics', 'conformity_variances',
        'status', 'validated_by', 'validated_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'availability_notified_date' => 'date',
            'delivery_date' => 'date',
            'sive_control_done' => 'boolean',
            'sive_control_date' => 'date',
            'vehicle_registration_date' => 'date',
            'technical_inspection_date' => 'date',
            'chassis_readable' => 'boolean',
            'dotation' => 'array',
            'insurance_start_date' => 'date',
            'insurance_end_date' => 'date',
            'real_characteristics' => 'array',
            'conformity_variances' => 'array',
            'validated_at' => 'datetime',
            'gps_latitude' => 'decimal:7',
            'gps_longitude' => 'decimal:7',
            'gps_accuracy' => 'decimal:2',
            'photos' => 'array',
        ];
    }

    public function damages()
    {
        return $this->hasMany(DeliveryDamage::class);
    }

    public function programLine(): BelongsTo
    {
        return $this->belongsTo(ProgramLine::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function reserves(): HasMany
    {
        return $this->hasMany(DeliveryReserve::class);
    }
}
