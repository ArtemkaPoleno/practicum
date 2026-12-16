<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['surname', 'name','patronymic', 'phone', 'active_role','avatar', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Автоматическое приведение типов данных.
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Профиль водителя (если есть).
     */
    public function driverLicense(): HasOne
    {
        return $this->hasOne(DriverLicense::class);
    }

    /**
     * Роли, назначенные пользователю.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * Транспортные средства, принадлежащие пользователю.
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /**
     * Водители,добавленные в избранное
     */
    public function favoriteDrivers()
    {
        return $this->belongsToMany(User::class,'favorite_drivers','passenger_id','driver_id')->withTimestamps();
    }
    /**
     * Статус водителя (связанный драйверский профиль).
     */
    public function driverState(): HasOne
    {
        return $this->hasOne(DriverState::class, 'user_id');
    }

    /**
     * Проверка, находится ли водитель на линии.
     */
    public function is_online(): bool
    {
        return $this->driverState?->is_online ?? false;
    }
}
