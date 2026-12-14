<?php

namespace App\Domain\Referential\Models;

use App\Domain\Referential\Concerns\SyncsToF42;
use App\Domain\Referential\Services\LegacyReferentialSyncService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Structure extends Model implements SyncsToF42
{
    use HasUuids;

    protected $fillable = ['code', 'name', 'sigle', 'region', 'direction', 'direction_id', 'site', 'type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function directionRelation(): BelongsTo
    {
        return $this->belongsTo(Direction::class, 'direction_id');
    }

    public function getDisplayLabelAttribute(): string
    {
        return $this->code . '-' . $this->name . ($this->sigle ? ' (' . $this->sigle . ')' : '');
    }

    public function f42ReferentialCode(): string { return 'ORG-09'; }

    public function f42ValueCode(): string
    {
        // Structure a un vrai code business stable (ex: "CIDEC-01") - priorite au code.
        return $this->code ?: app(LegacyReferentialSyncService::class)->slugify($this->name);
    }

    public function f42Label(): string
    {
        return $this->code ? "{$this->code} - {$this->name}" : $this->name;
    }

    public function f42ValueJson(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'sigle' => $this->sigle,
            'region' => $this->region,
            'site' => $this->site,
            'type' => $this->type,
            'legacy_id' => $this->id,
        ];
    }

    public function f42ScopeJson(): ?array
    {
        if (!$this->directionRelation) {
            return null;
        }
        return [
            'direction_code' => $this->directionRelation->code,
            'direction_legacy_id' => $this->direction_id,
        ];
    }

    public function f42IsActive(): bool { return (bool) $this->is_active; }
}
