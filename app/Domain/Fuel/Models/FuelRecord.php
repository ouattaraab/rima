<?php

namespace App\Domain\Fuel\Models;

use App\Domain\Referential\Models\FuelType;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelRecord extends Model
{
    use HasUuids;

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'fuel_type_id',
        'source',
        'quantity_liters',
        'unit_price',
        'total_cost',
        'mileage_at_fill',
        'fill_date',
        'station_name',
        'card_number',
        'bon_number',
        'receipt_photo',
        'notes',
        'status',
        'validated_by',
        'validated_at',
        'rejection_reason',
        'rejection_comment',
        'created_by',
        'import_id',
    ];

    protected function casts(): array
    {
        return [
            'fill_date' => 'date',
            'validated_at' => 'datetime',
            'quantity_liters' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'mileage_at_fill' => 'integer',
        ];
    }

    // ── Sources disponibles ─────────────────────────────────
    public const SOURCES = [
        'station_interne' => 'Station interne',
        'station_externe' => 'Station externe',
        'carte_carburant' => 'Carte carburant',
        'cuve' => 'Cuve',
        'bon_carburant' => 'Bon carburant',
    ];

    public const STATUSES = [
        'draft' => 'Brouillon',
        'validated' => 'Validé',
        'rejected' => 'Rejeté',
    ];

    // ── Relations ───────────────────────────────────────────
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(FuelImport::class, 'import_id');
    }

    // ── Scopes ──────────────────────────────────────────────
    public function scopeDraft($query)
    {
        return $query->where('fuel_records.status', 'draft');
    }

    public function scopeValidated($query)
    {
        return $query->where('fuel_records.status', 'validated');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeForVehicle($query, string $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeInPeriod($query, $start, $end)
    {
        return $query->whereBetween('fuel_records.fill_date', [$start, $end]);
    }

    public function scopeForSource($query, string $source)
    {
        return $query->where('source', $source);
    }

    // ── Helpers ─────────────────────────────────────────────
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isValidated(): bool
    {
        return $this->status === 'validated';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'rejected']);
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'validated' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Validé</span>',
            'rejected' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-red-50 text-red-700 border border-red-200">Rejeté</span>',
            default => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Brouillon</span>',
        };
    }

    /**
     * Calcul de la consommation L/100km par rapport au plein précédent du même véhicule.
     */
    public function getConsumptionRateAttribute(): ?float
    {
        if (!$this->mileage_at_fill) {
            return null;
        }

        $previousRecord = static::where('vehicle_id', $this->vehicle_id)
            ->where('fill_date', '<', $this->fill_date)
            ->whereNotNull('mileage_at_fill')
            ->orderBy('fill_date', 'desc')
            ->first();

        if (!$previousRecord || !$previousRecord->mileage_at_fill) {
            return null;
        }

        $kmDiff = $this->mileage_at_fill - $previousRecord->mileage_at_fill;

        if ($kmDiff <= 0) {
            return null;
        }

        return round(($this->quantity_liters / $kmDiff) * 100, 2);
    }
}
