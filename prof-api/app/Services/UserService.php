<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserService
{   
    public function register(array $data): User
    {   
        $roles = ($data['roles'] ?? null) ?: ['customer'];

        $user = User::create([
            'surname' => $data['surname'],
            'name' => $data['name'],
            'patronymic' => $data['patronymic'] ?? null,
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
        ]);

        $roleIds = Role::whereIn('name', $roles)->pluck('id');
        $user->roles()->attach($roleIds);

        if (in_array('driver', $roles, true)) {
            $hasLoaders = $data['has_loaders'] ?? false;
            $user->driverLicense()->create([
                'license_number'     => $data['license_number'] ?? null,
                'license_date'       => $data['license_date'] ?? null,
                'license_categories' => $data['license_categories'] ?? null,
                'has_loaders'        => $hasLoaders,
                'loaders_count'      => $hasLoaders ? ($data['loaders_count'] ?? 0) : 0,
            ]);
        }

        return $user->refresh()->load(['roles:id,name', 'driverLicense']);
    }

    public function update(User $user, array $data): User
    {   
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if (array_key_exists('roles', $data)) {
            $roles = $data['roles'];
            if (empty($roles)) {
                $roles = ['customer'];
            }
            $roleIds = Role::whereIn('name', $roles)->pluck('id');
            $user->roles()->sync($roleIds);
            unset($data['roles']);
        }

        // Подготавливаем данные для профиля водителя, если они были переданы
        $driverProfileData = array_filter([
            'license_number' => $data['license_number'] ?? null,
            'license_date' => $data['license_date'] ?? null,
            'license_categories' => $data['license_categories'] ?? null,
            'has_loaders' => $data['has_loaders'] ?? null,
            'loaders_count' => $data['loaders_count'] ?? null,
        ], fn ($value) => !is_null($value));

        // Проверяем, является ли пользователь водителем (по ролям или наличию профиля водителя)
        $isDriver = $user->roles()->where('name', 'driver')->exists() || $user->driverLicense()->exists();

        if (!empty($driverProfileData) && $isDriver) {
            $user->driverLicense()->updateOrCreate(
                ['user_id' => $user->id],
                $driverProfileData
            );
        }

        unset(
            $data['license_number'],
            $data['license_date'],
            $data['license_categories'],
            $data['has_loaders'],
            $data['loaders_count']
        );

        $user->update($data);
        return $user->load(['roles:id,name', 'driverLicense']);
    }

    public function delete(User $user, string $password): void
    {   
        if (!Hash::check($password, $user->password)) {
            throw new RuntimeException('Неверный пароль для подтверждения удаления.');
        }

        $user->tokens()->delete();
        $user->delete();
    }
}
