<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModeTransport extends Model
{
    protected $fillable = ['name', 'characteristics'];
    
    protected $casts = [
        'characteristics' => 'array' 
    ];
    
    /**
     * Все машины этого типа
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'mode_transports_id');
    }

    /**
     * Все тарифные позиции прайс-листа для этого вида техники
     */
    public function priceLists(): HasMany
    {
        return $this->hasMany(PriceList::class, 'mode_transport_id');
    }
}
