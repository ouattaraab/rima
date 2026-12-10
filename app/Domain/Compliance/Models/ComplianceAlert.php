<?php

namespace App\Domain\Compliance\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceAlert extends Model
{
    use HasUuids;

    protected $table = 'compliance_alerts';

    protected $fillable = [
        'vehicle_id',
        'alert_type',
        'severity',
        'title',
        'message',
        'expiry_date',
        'days_remaining',
        'is_resolved',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'days_remaining' => 'integer',
            'is_resolved' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    // -- Constants -------------------------------------------------------
    public const ALERT_TYPES = [
        'insurance_expiry' => 'Expiration assurance',
        'inspection_expiry' => 'Expiration controle technique',
        'permit_expiry' => 'Expiration permis',
        'contract_end' => 'Fin de contrat',
    ];

    public const SEVERITIES = [
        'info' => 'Information',
        'warning' => 'Avertissement',
        'critical' => 'Critique',
        'expired' => 'Expire',
    ];

    // -- Relations -------------------------------------------------------
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // -- Scopes ----------------------------------------------------------
    public function scopeUnresolved($query)
    {
        return $query->where('compliance_alerts.is_resolved', false);
    }

    public function scopeCritical($query)
    {
        return $query->where('compliance_alerts.severity', 'critical');
    }

    public function scopeExpired($query)
    {
        return $query->where('compliance_alerts.severity', 'expired');
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('compliance_alerts.alert_type', $type);
    }

    // -- Helpers ---------------------------------------------------------
    public function isExpired(): bool
    {
        return ($this->days_remaining ?? 0) < 0;
    }

    // -- Accessors -------------------------------------------------------
    public function getSeverityBadgeAttribute(): string
    {
        return match ($this->severity) {
            'info' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Information</span>',
            'warning' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Avertissement</span>',
            'critical' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-orange-50 text-orange-700 border border-orange-200">Critique</span>',
            'expired' => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-red-50 text-red-700 border border-red-200">Expire</span>',
            default => '<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200">-</span>',
        };
    }
}
