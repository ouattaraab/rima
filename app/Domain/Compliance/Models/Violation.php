<?php

namespace App\Domain\Compliance\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Violation extends Model
{
    use HasUuids;

    protected $table = 'violations';

    protected $fillable = [
        'reference',
        'vehicle_id',
        'driver_id',
        'type',
        'violation_date',
        'location',
        'fine_amount',
        'paid_amount',
        'due_date',
        'payment_date',
        'payment_status',
        'payment_reference',
        'status',
        'description',
        'photos',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'violation_date' => 'date',
            'due_date' => 'date',
            'payment_date' => 'date',
            'fine_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'photos' => 'json',
        ];
    }

    // -- Constants -------------------------------------------------------
    public const TYPES = [
        'exces_vitesse' => 'Exces de vitesse',
        'stationnement' => 'Stationnement interdit',
        'defaut_assurance' => 'Defaut d\'assurance',
        'defaut_visite' => 'Defaut de visite technique',
        'defaut_permis' => 'Defaut de permis',
        'feu_rouge' => 'Feu rouge / Stop',
        'telephone' => 'Telephone au volant',
        'autre' => 'Autre',
    ];

    public const STATUSES = [
        'draft' => 'Brouillon',
        'confirmed' => 'Confirmee',
        'paid' => 'Payee',
        'contested' => 'Contestee',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Impayee',
        'partial' => 'Partiel',
        'paid' => 'Payee',
    ];

    // -- Boot (auto-reference) ------------------------------------------
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($violation) {
            if (empty($violation->reference)) {
                $year = now()->format('Y');
                $last = static::where('reference', 'like', "PV-{$year}-%")->orderByDesc('reference')->first();
                $next = $last ? ((int) substr($last->reference, -4)) + 1 : 1;
                $violation->reference = "PV-{$year}-" . str_pad($next, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    // -- Relations -------------------------------------------------------
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // -- Scopes ----------------------------------------------------------
    public function scopeUnpaid($query)
    {
        return $query->where('violations.payment_status', '!=', 'paid');
    }

    public function scopePaid($query)
    {
        return $query->where('violations.payment_status', 'paid');
    }

    public function scopeForVehicle($query, string $vehicleId)
    {
        return $query->where('violations.vehicle_id', $vehicleId);
    }

    public function scopeInPeriod($query, $start, $end)
    {
        return $query->whereBetween('violations.violation_date', [$start, $end]);
    }

    // -- Helpers ---------------------------------------------------------
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->due_date
            && $this->due_date->lt(now()->startOfDay())
            && $this->payment_status !== 'paid';
    }

    public function remainingAmount(): float
    {
        return round(($this->fine_amount ?? 0) - ($this->paid_amount ?? 0), 2);
    }

    // -- Accessors -------------------------------------------------------
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'confirmed' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">Confirmee</span>',
            'paid' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Payee</span>',
            'contested' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Contestee</span>',
            default => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200">Brouillon</span>',
        };
    }

    public function getPaymentStatusBadgeAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Payee</span>',
            'partial' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Partiel</span>',
            default => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-red-50 text-red-700 border border-red-200">Impayee</span>',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
