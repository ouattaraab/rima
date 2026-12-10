<?php

namespace App\Domain\Fuel\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelImport extends Model
{
    use HasUuids;

    protected $fillable = [
        'filename',
        'source',
        'records_count',
        'success_count',
        'error_count',
        'errors_detail',
        'imported_by',
    ];

    protected function casts(): array
    {
        return [
            'errors_detail' => 'array',
            'records_count' => 'integer',
            'success_count' => 'integer',
            'error_count' => 'integer',
        ];
    }

    // ── Relations ───────────────────────────────────────────
    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(FuelRecord::class, 'import_id');
    }

    // ── Helpers ─────────────────────────────────────────────
    public function hasErrors(): bool
    {
        return $this->error_count > 0;
    }

    public function getSuccessRateAttribute(): float
    {
        if ($this->records_count <= 0) {
            return 0;
        }

        return round(($this->success_count / $this->records_count) * 100, 1);
    }
}
