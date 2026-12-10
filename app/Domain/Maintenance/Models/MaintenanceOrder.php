<?php

namespace App\Domain\Maintenance\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceOrder extends Model
{
    use HasUuids;

    protected $table = 'maintenance_orders';

    protected $fillable = [
        'reference',
        'vehicle_id',
        'garage_id',
        'type',
        'category',
        'priority',
        'status',
        'description',
        'diagnosis',
        'entry_date',
        'estimated_completion',
        'actual_completion',
        'mileage_at_entry',
        'labor_cost',
        'parts_cost',
        'notes',
        'internal_notes',
        'attachments',
        'reported_by',
        'assigned_to',
        'validated_by',
        'validated_at',
        'completed_by',
        'completed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'estimated_completion' => 'date',
            'actual_completion' => 'date',
            'validated_at' => 'datetime',
            'completed_at' => 'datetime',
            'labor_cost' => 'decimal:2',
            'parts_cost' => 'decimal:2',
            'estimated_cost' => 'decimal:2',
            'actual_cost' => 'decimal:2',
            'mileage_at_entry' => 'integer',
            'attachments' => 'json',
        ];
    }

    // -- Constants -------------------------------------------------------
    public const STATUSES = [
        'draft' => 'Brouillon',
        'pending' => 'En attente',
        'in_progress' => 'En cours',
        'completed' => 'Termine',
        'cancelled' => 'Annule',
    ];

    public const TYPES = [
        'preventive' => 'Preventive',
        'corrective' => 'Corrective',
    ];

    public const CATEGORIES = [
        'vidange' => 'Vidange',
        'freins' => 'Freins',
        'pneus' => 'Pneumatiques',
        'carrosserie' => 'Carrosserie',
        'electrique' => 'Electrique',
        'climatisation' => 'Climatisation',
        'moteur' => 'Moteur',
        'suspension' => 'Suspension',
        'transmission_repair' => 'Transmission',
        'autre' => 'Autre',
    ];

    public const PRIORITIES = [
        'low' => 'Basse',
        'medium' => 'Moyenne',
        'high' => 'Haute',
        'urgent' => 'Urgente',
    ];

    // -- Boot (auto-reference) ------------------------------------------
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->reference)) {
                $year = now()->format('Y');
                $last = static::where('reference', 'like', "BI-{$year}-%")->orderByDesc('reference')->first();
                $next = $last ? ((int) substr($last->reference, -4)) + 1 : 1;
                $order->reference = "BI-{$year}-" . str_pad($next, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    // -- Relations -------------------------------------------------------
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function garage(): BelongsTo
    {
        return $this->belongsTo(Garage::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(MaintenancePart::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // -- Scopes ----------------------------------------------------------
    public function scopeDraft($query)
    {
        return $query->where('maintenance_orders.status', 'draft');
    }

    public function scopePending($query)
    {
        return $query->where('maintenance_orders.status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('maintenance_orders.status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('maintenance_orders.status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('maintenance_orders.status', 'cancelled');
    }

    public function scopeForVehicle($query, string $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeInPeriod($query, $start, $end)
    {
        return $query->whereBetween('maintenance_orders.entry_date', [$start, $end]);
    }

    // -- Helpers ---------------------------------------------------------
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'pending']);
    }

    // -- Accessors -------------------------------------------------------
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? $this->priority;
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'completed' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Termine</span>',
            'in_progress' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">En cours</span>',
            'pending' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">En attente</span>',
            'cancelled' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-red-50 text-red-700 border border-red-200">Annule</span>',
            default => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200">Brouillon</span>',
        };
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-red-50 text-red-700 border border-red-200">Urgente</span>',
            'high' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Haute</span>',
            'medium' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">Moyenne</span>',
            default => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200">Basse</span>',
        };
    }

    public function getDurationDaysAttribute(): int
    {
        $start = $this->entry_date;
        if (!$start) {
            return 0;
        }
        $end = $this->actual_completion ?? now();
        return (int) $start->diffInDays($end);
    }

    public function getTotalComputedCostAttribute(): float
    {
        return round(($this->labor_cost ?? 0) + ($this->parts_cost ?? 0), 2);
    }
}
