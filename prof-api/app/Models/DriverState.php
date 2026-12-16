<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverState extends Model
{
    protected $fillable = [
        'user_id', 'vehicle_id', 'is_online', 'status', 'latitude', 'longitude', 'location_updated_at', 'balance'
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_updated_at' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id'); 
    }

    /**
     * Так как у нас еще нету метода для поиска водителей, то нейронка выдала вот это
     */
    public function scopeNearestTo($query, $latitude, $longitude, $radiusInKm = 10)
    {
        return $query->selectRaw("*, (6371 * acos(cos(radians(?)) 
                    * cos(radians(latitude)) 
                    * cos(radians(longitude) - radians(?)) 
                    + sin(radians(?)) 
                    * sin(radians(latitude)))) AS distance", [$latitude, $longitude, $latitude])
            ->where('is_online', true)
            ->where('status', 'available')
            ->having('distance', '<=', $radiusInKm)
            ->orderBy('distance', 'asc');
    }
}
