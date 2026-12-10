<?php

namespace App\Domain\Maintenance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePart extends Model
{
    use HasUuids;

    protected $table = 'maintenance_parts';

    protected $fillable = [
        'maintenance_order_id',
        'name',
        'reference',
        'quantity',
        'unit_price',
        'total_price',
        'supplier',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    // -- Relations -------------------------------------------------------
    public function maintenanceOrder(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class);
    }
}
