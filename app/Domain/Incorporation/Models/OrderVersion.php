<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderVersion extends Model
{
    use HasUuids;

    protected $fillable = [
        'order_id',
        'version_number',
        'pdf_path',
        'word_path',
        'signed_version_path',
        'signed_at',
        'signed_by',
        'is_modificatrice',
        'modification_motif',
        'snapshot_data',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'date',
            'is_modificatrice' => 'boolean',
            'snapshot_data' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
