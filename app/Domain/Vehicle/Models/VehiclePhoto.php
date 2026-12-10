<?php

namespace App\Domain\Vehicle\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehiclePhoto extends Model
{
    use HasUuids;

    protected $fillable = [
        'vehicle_id', 'photo_type', 'file_path', 'thumbnail_path',
        'original_name', 'size_bytes', 'width', 'height',
        'gps_latitude', 'gps_longitude', 'captured_at', 'comment',
        // Phase 2 : champs ajoutes par migrations 100021 et 110003
        'step', 'view_type', 'gps_coordinates', 'gps_accuracy',
        'reserve_id', 'mandatory',
        'taken_at', 'location_text', 'photographer_name_snapshot',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'taken_at' => 'datetime',
            'gps_latitude' => 'decimal:8',
            'gps_longitude' => 'decimal:8',
            'gps_accuracy' => 'decimal:2',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'mandatory' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\User\Models\User::class, 'uploaded_by');
    }

    public function reserve(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Incorporation\Models\DeliveryReserve::class, 'reserve_id');
    }

    public function getThumbnailUrlAttribute(): string
    {
        if ($this->thumbnail_path && str_starts_with($this->thumbnail_path, 'http')) {
            return $this->thumbnail_path;
        }
        return $this->thumbnail_path ? asset('storage/' . $this->thumbnail_path) : $this->getUrlAttribute();
    }

    public function getUrlAttribute(): string
    {
        if ($this->file_path && str_starts_with($this->file_path, 'http')) {
            return $this->file_path;
        }
        return $this->file_path ? asset('storage/' . $this->file_path) : '';
    }
}
