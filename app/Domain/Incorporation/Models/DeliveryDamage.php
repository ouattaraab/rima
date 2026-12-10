<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F07 CT-F07-05 — Dommage physique sur un véhicule réceptionné.
 * Distinct des « réserves » qui portent sur la conformité contractuelle.
 * Au moins 1 photo est OBLIGATOIRE avant validation.
 */
class DeliveryDamage extends Model
{
    use HasUuids;

    protected $table = 'delivery_damages';

    protected $fillable = [
        'delivery_id',
        'location',
        'severity',
        'description',
        'photo_paths',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'photo_paths' => 'array',
        ];
    }

    public const LOCATIONS = ['front', 'rear', 'left_side', 'right_side', 'roof', 'interior', 'engine', 'wheels', 'other'];
    public const SEVERITIES = ['scratch', 'dent', 'crack', 'broken', 'missing_part', 'other'];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
