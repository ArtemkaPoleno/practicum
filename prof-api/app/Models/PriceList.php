<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceList extends Model
{   
    /**
    * Поля, разрешенные для массового заполнения.
    */
    protected $fillable = [
        'mode_transport_id',
        'category',
        'name',
        'price_per_km',
        'price_per_minute',
        'min_time_minutes',
        'landing_price',
        'minimal_price',
        'billing_mode',
        'urban_coefficient',
        'suburban_coefficient',
        'peak_coefficient',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_per_km' => 'decimal:2',
        'price_per_minute' => 'decimal:2',
        'landing_price' => 'decimal:2',
        'minimal_price' => 'decimal:2',
        'urban_coefficient' => 'decimal:2',
        'suburban_coefficient' => 'decimal:2',
        'peak_coefficient' => 'decimal:2',
        'min_time_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Каждая запись в прайс-листе может принадлежать конкретному виду транспорта.
     */
    public function modeTransport(): BelongsTo
    {
        return $this->belongsTo(ModeTransport::class);
    }
}
