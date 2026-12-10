<?php

namespace App\Domain\Referential\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class VehicleCategory extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'vehicle_type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
