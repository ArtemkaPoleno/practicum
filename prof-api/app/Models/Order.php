<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\ModeTransport;

class Order extends Model
{   
    protected $fillable = [
        'client_id',
        'driver_id',
        'loader_id',
        'loaders_count',
        'loader_service',
        'mode_transport_id',
        'cargo_name',
        'cargo_type',
        'weight_kg',
        'single_location',
        'route_from',
        'route_to',
        'route_from_lat',
        'route_from_lng',
        'route_to_lat',
        'route_to_lng',
        'distance_kilometers',
        'duration_minutes',
        'price_rub',
        'cargo_surcharge_rub',
        'offer_price_rub',
        'offer_duration_minutes',
        'status',
        'vehicle_id',
        'fleet_unit_id',
        'paid_at',
    ];

    protected $casts = [
        'single_location' => 'boolean',
        'cargo_surcharge_rub' => 'integer',
        'offer_price_rub' => 'integer',
        'offer_duration_minutes' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function loader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'loader_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function modeTransport(): BelongsTo
    {
        return $this->belongsTo(ModeTransport::class);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['searching', 'in_progress']);
    }

    public function scopeCompleted($query)
    {
        return $query->whereIn('status', ['completed', 'cancelled']);
    }
}
