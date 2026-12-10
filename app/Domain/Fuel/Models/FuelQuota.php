<?php

namespace App\Domain\Fuel\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FuelQuota extends Model
{
    use HasUuids;

    protected $fillable = [
        'quotable_type',
        'quotable_id',
        'period_type',
        'period_start',
        'period_end',
        'quota_liters',
        'quota_amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'quota_liters' => 'decimal:2',
            'quota_amount' => 'decimal:2',
        ];
    }

    public const PERIOD_TYPES = [
        'monthly' => 'Mensuel',
        'quarterly' => 'Trimestriel',
        'yearly' => 'Annuel',
    ];

    // ── Relations ───────────────────────────────────────────
    public function quotable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Computed ────────────────────────────────────────────

    /**
     * Litres consommés dans la période pour l'entité.
     */
    public function getUsageAttribute(): float
    {
        return (float) FuelRecord::where('vehicle_id', $this->quotable_id)
            ->when($this->quotable_type !== 'vehicle', function ($q) {
                // Si c'est une direction/structure, on récupère les véhicules liés
                return $q->whereHas('vehicle', function ($vq) {
                    if (str_contains($this->quotable_type, 'Direction')) {
                        $vq->whereHas('structureRelation', fn($sq) => $sq->where('direction_id', $this->quotable_id));
                    } else {
                        $vq->where('structure_ci', $this->quotable_id);
                    }
                });
            })
            ->validated()
            ->inPeriod($this->period_start, $this->period_end)
            ->sum('quantity_liters');
    }

    /**
     * Pourcentage d'utilisation du quota.
     */
    public function getUsagePercentageAttribute(): float
    {
        if ($this->quota_liters <= 0) {
            return 0;
        }

        return round(($this->usage / $this->quota_liters) * 100, 1);
    }

    /**
     * Le quota est-il dépassé ?
     */
    public function isExceeded(): bool
    {
        return $this->usage_percentage > 100;
    }

    /**
     * Niveau d'alerte : green, amber, red.
     */
    public function getAlertLevelAttribute(): string
    {
        $pct = $this->usage_percentage;

        if ($pct > 100) return 'red';
        if ($pct >= 80) return 'amber';
        return 'green';
    }

    public function getPeriodTypeLabelAttribute(): string
    {
        return self::PERIOD_TYPES[$this->period_type] ?? $this->period_type;
    }
}
