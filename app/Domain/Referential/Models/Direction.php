<?php

namespace App\Domain\Referential\Models;

use App\Domain\Referential\Concerns\SyncsToF42;
use App\Domain\Referential\Services\LegacyReferentialSyncService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model implements SyncsToF42
{
    use HasUuids;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function structures(): HasMany
    {
        return $this->hasMany(Structure::class, 'direction_id');
    }

    public function f42ReferentialCode(): string { return 'ORG-08'; }

    public function f42ValueCode(): string
    {
        // Direction a un vrai code business stable - on le prend tel quel.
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
            'legacy_id' => $this->id,
        ];
    }

    public function f42ScopeJson(): ?array { return null; }
    public function f42IsActive(): bool { return (bool) $this->is_active; }
}
