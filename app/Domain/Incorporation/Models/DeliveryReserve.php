<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryReserve extends Model
{
    use HasUuids;

    protected $fillable = [
        'delivery_id',
        'description',
        'severity',
        'status',
        'lifted_at',
        'lifted_by',
        'resolution_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'lifted_at' => 'date',
        ];
    }

    public const SEVERITIES = ['minor', 'major', 'blocker'];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function lifter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by');
    }
}
