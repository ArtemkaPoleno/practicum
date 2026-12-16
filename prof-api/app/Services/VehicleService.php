<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Support\Collection;

class VehicleService
{   
    public function createVehicle(User $user, array $data): Vehicle
    {   
        // Создаем новую технику, связывая ее с пользователем и устанавливая статус "available" и пустой путь к фотографии по умолчанию
        return $user->vehicles()->create(array_merge($data, [
            'status' => 'available',
            'photo_path' => $data['photo_path'] ?? null,
        ]));
    }

    public function deleteVehicle(User $user, Vehicle $vehicle): void
    {   
        if ($vehicle->user_id !== $user->id) {
            abort(404); 
        }
        $vehicle->delete();
    }

    public function listVehicles(User $user): Collection
    {   
        return $user->vehicles()->with('modeTransport')->orderBy('created_at', 'desc')->get();
    }

    public function getVehicle(User $user, Vehicle $vehicle): Vehicle
    {   
        if ($vehicle->user_id !== $user->id) {
            abort(404); 
        }
        return $vehicle->load('modeTransport');
    }
}
