<?php

namespace App\Domain\Referential\Models;

use App\Domain\Referential\Concerns\SyncsToF42;
use App\Domain\Referential\Services\LegacyReferentialSyncService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleModel extends Model implements SyncsToF42
{
    use HasUuids;

    protected $fillable = ['brand_id', 'name', 'category', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function f42ReferentialCode(): string { return 'VEH-12'; }

    public function f42ValueCode(): string
    {
        $sync = app(LegacyReferentialSyncService::class);
        $brandSlug = $this->brand ? $sync->slugify($this->brand->name) : 'UNKNOWN';
        return $brandSlug . '__' . $sync->slugify($this->name);
    }

    public function f42Label(): string
    {
        return ($this->brand->name ?? '?') . ' ' . $this->name;
    }

    public function f42ValueJson(): array
    {
        return [
            'name' => $this->name,
            'brand' => $this->brand->name ?? null,
            'category' => $this->category,
            'legacy_id' => $this->id,
        ];
    }

    public function f42ScopeJson(): ?array
    {
        $sync = app(LegacyReferentialSyncService::class);
        return $this->brand
            ? ['brand_code' => $sync->slugify($this->brand->name), 'brand_legacy_id' => $this->brand_id]
            : null;
    }

    public function f42IsActive(): bool { return (bool) $this->is_active; }
}
