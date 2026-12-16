<?php

namespace App\Http\Controllers;

use App\Http\Requests\DriverLine\ToggleLineRequest;
use App\Http\Requests\DriverLine\UpdateGpsRequest;

class DriverLineController extends Controller
{
    public function toggleLine(ToggleLineRequest $request)
    {
        $user = $request->user();
        $state = $user->driverState()->firstOrCreate(['user_id' => $user->id]);

        $state->update([
            'is_online' => $request->is_online,
            'vehicle_id' => $request->is_online ? $request->vehicle_id : null,
            'status' => 'available',
            'latitude' => $request->is_online ? ($request->latitude ?? $state->latitude) : $state->latitude,
            'longitude' => $request->is_online ? ($request->longitude ?? $state->longitude) : $state->longitude,
            'location_updated_at' => $request->is_online ? now() : $state->location_updated_at,
        ]);

        $message = $request->is_online ? 'Вы успешно вышли на линию' : 'Вы ушли с линии';

        return response()->json(['message' => $message, 'is_online' => $state->is_online]);
    }

    public function updateCoordinates(UpdateGpsRequest $request)
    {
        $user = $request->user();

        if ($user->driverState && $user->driverState->is_online) {
            $user->driverState->update([
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'location_updated_at' => now()
            ]);
            return response()->json(['status' => 'Координаты обновлены']);
        }

        return response()->json(['message' => 'Водитель не на линии'], 422);
    }
}
