<?php

namespace App\Domain\Incorporation\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourcingAttachment extends Model
{
    use HasUuids;

    protected $fillable = [
        'sourcing_id',
        'type',
        'file_path',
        'original_name',
        'size_bytes',
        'version',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function sourcing(): BelongsTo
    {
        return $this->belongsTo(Sourcing::class);
    }
}
