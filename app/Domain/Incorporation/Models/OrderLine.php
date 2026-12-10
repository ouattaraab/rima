<?php

namespace App\Domain\Incorporation\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'order_id',
        'program_line_id',
        'model_code',
        'retained_price',
        'quantity',
        'validated_quantity_at_order',
    ];

    protected function casts(): array
    {
        return [
            'retained_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function programLine(): BelongsTo
    {
        return $this->belongsTo(ProgramLine::class);
    }
}
