<?php

namespace App\Domain\Referential\Models;

use App\Domain\Referential\Concerns\SyncsToF42;
use App\Domain\Referential\Services\LegacyReferentialSyncService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class VehicleCategory extends Model implements SyncsToF42
{
    use HasUuids;

    protected $fillable = ['name', 'vehicle_type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function f42ReferentialCode(): string { return 'VEH-02'; }

    public function f42ValueCode(): string
    {
        $sync = app(LegacyReferentialSyncService::class);
        $typeSlug = $this->vehicle_type ? $sync->slugify($this->vehicle_type) : 'UNKNOWN';
        return $typeSlug . '__' . $sync->slugify($this->name);
    }

    public function f42Label(): string
    {
        return $this->name;
    }

    public function f42ValueJson(): array
    {
        return [
            'name' => $this->name,
            'vehicle_type' => $this->vehicle_type,
            'legacy_id' => $this->id,
        ];
    }

    public function f42ScopeJson(): ?array
    {
        $sync = app(LegacyReferentialSyncService::class);
        return $this->vehicle_type ? ['vehicle_type' => $sync->slugify($this->vehicle_type)] : null;
    }

    public function f42IsActive(): bool { return (bool) $this->is_active; }
}
