<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{   
    /**
     * Поля, разрешенные для массового заполнения.
     */
    protected $fillable = [
        'user_id',
        'mode_transports_id',
        'mark',
        'model',
        'vin_or_body_number',
        'photo_path',
        'status'
    ];

    /**
     * Владелец (пользователь), которому принадлежит транспортное средство.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Профиль водителя, за которым сейчас закреплена эта машина.
     */
    public function driverLicense(): HasOne
    {
        return $this->hasOne(DriverLicense::class);
    }

    /**
     * Все заказы, которые выполнялись или выполняются на этой машине.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Вид транспорта.
     */
    public function modeTransport(): BelongsTo
    {   
        return $this->belongsTo(ModeTransport::class, 'mode_transports_id');
    }
}
