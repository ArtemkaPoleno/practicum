<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FleetUnit extends Model
{
    protected $fillable = [
        'plate',
        'model',
        'kind',
        'kind_label',
        'image',
        'specs',
        'price_label',
        'landing_label',
        'status',
        'route_key',
        'offset_meters',
        'cruise_speed_kmh',
        'motion_started_at',
        'latitude',
        'longitude',
        'bearing',
    ];

    protected $casts = [
        'specs' => 'array',
        'offset_meters' => 'float',
        'cruise_speed_kmh' => 'integer',
        'motion_started_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'bearing' => 'float',
    ];

    public function isFree(): bool
    {
        return $this->status === 'free';
    }
}
