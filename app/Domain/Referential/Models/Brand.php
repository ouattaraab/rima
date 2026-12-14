<?php

namespace App\Domain\Referential\Models;

use App\Domain\Referential\Concerns\SyncsToF42;
use App\Domain\Referential\Services\LegacyReferentialSyncService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model implements SyncsToF42
{
    use HasUuids;

    protected $fillable = ['name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function vehicleModels(): HasMany
    {
        return $this->hasMany(VehicleModel::class);
    }

    public function f42ReferentialCode(): string { return 'VEH-11'; }
    public function f42ValueCode(): string { return app(LegacyReferentialSyncService::class)->slugify($this->name); }
    public function f42Label(): string { return $this->name; }
    public function f42ValueJson(): array { return ['name' => $this->name, 'legacy_id' => $this->id]; }
    public function f42ScopeJson(): ?array { return null; }
    public function f42IsActive(): bool { return (bool) $this->is_active; }
}
