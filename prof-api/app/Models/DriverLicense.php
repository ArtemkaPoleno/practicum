<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverLicense extends Model
{
    /**
     * Имя таблицы в базе данных.
     */
    protected $table = 'driver_license';

    /**
     * Поля, разрешенные для массового заполнения.
     */
    protected $fillable = [
        'user_id', 
        'vehicle_id',
        'license_number', 
        'license_date', 
        'license_categories', 
        'has_loaders', 
        'loaders_count'
    ];

    /**
     * Автоматическое приведение типов данных из базы.
     */
    protected $casts = [
        'license_categories' => 'array',
        'has_loaders' => 'boolean',
    ];

    /**
     * Пользователь, которому принадлежит этот профиль.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Закрепленное за водителем транспортное средство.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
