<?php

namespace App\Domain\User\Models;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Notification\Models\Notification;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehicleHistory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, HasRoles, Notifiable;

    protected $fillable = [
        'username',
        'email',
        'password',
        'first_name',
        'last_name',
        'phone',
        'role',
        'organization',
        'region',
        'is_active',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'failed_login_attempts',
        'locked_until',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relations
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'collected_by');
    }

    public function validatedVehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'validated_by');
    }

    public function vehicleHistories(): HasMany
    {
        return $this->hasMany(VehicleHistory::class, 'changed_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // ── Role helpers (delegate to Spatie HasRoles) ──

    public function isAgentCidec(): bool
    {
        return $this->hasRole('agent_cidec');
    }

    public function isSupervisorCidec(): bool
    {
        return $this->hasRole('supervisor_cidec');
    }

    public function isSupervisorSodeci(): bool
    {
        return $this->hasRole('supervisor_sodeci');
    }

    public function isAdminSodeci(): bool
    {
        return $this->hasRole('admin_sodeci');
    }

    public function isCidec(): bool
    {
        return $this->organization === 'CIDEC';
    }

    public function isSodeci(): bool
    {
        return $this->organization === 'SODECI';
    }

    public function isFinanceDbcg(): bool
    {
        return $this->hasRole('finance_dbcg');
    }

    public function isFinanceDfc(): bool
    {
        return $this->hasRole('finance_dfc');
    }

    public function isFinance(): bool
    {
        return $this->hasAnyRole(['finance_dbcg', 'finance_dfc']);
    }

    public function isValidateur(): bool
    {
        return $this->hasRole('validateur_sodeci');
    }

    public function isLimitedRole(): bool
    {
        return !$this->hasPermissionTo('dashboard.view');
    }

    public function canEditFinancial(): bool
    {
        return $this->hasAnyPermission(['financial.update_dfc', 'financial.update_dbcg']);
    }

    public function getRoleLabelAttribute(): string
    {
        // Use Spatie role name first, fallback to legacy column
        $spatieRole = $this->roles->first();
        $roleName = $spatieRole ? $spatieRole->name : $this->role;

        return match ($roleName) {
            'agent_cidec' => 'Agent CIDEC',
            'supervisor_cidec' => 'Superviseur CIDEC',
            'supervisor_sodeci' => 'Superviseur SODECI',
            'admin_sodeci' => 'Admin SODECI',
            'finance_dbcg' => 'Finance DBCG',
            'finance_dfc' => 'Finance DFC',
            'validateur_sodeci' => 'Validateur SODECI',
            default => $spatieRole ? $spatieRole->name : ($this->role ?? 'N/A'),
        };
    }

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function getFullNameAttribute(): string
    {
        $full = trim("{$this->first_name} {$this->last_name}");

        return $full !== '' ? $full : (string) ($this->username ?? '');
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1) . substr($this->last_name, 0, 1));
    }
}
