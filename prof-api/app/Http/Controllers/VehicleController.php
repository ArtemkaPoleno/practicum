<?php

namespace App\Http\Controllers;

use App\Http\Requests\Vehicle\CreateVehicleRequest;
use App\Services\VehicleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Vehicle;

class VehicleController extends Controller
{   
    function __construct(protected VehicleService $vehicleService)
    {
    }

    public function store(CreateVehicleRequest $request): JsonResponse
    {   
        // Берем валидированные текстовые поля
        $data = $request->validated();

        // Если к запросу прикреплен файл 'photo'
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('vehicles', 'public');
        }

        $vehicle = $this->vehicleService->createVehicle($request->user(), $data);

        // Возвращаем JSON ответ
        return response()->json([
            'status' => 'success',
            'message' => 'Новая техника успешно добавлена в ваш профиль!',
            'vehicle' => $vehicle,
            'photo_url' => $vehicle->photo_path ? asset('storage/' . $vehicle->photo_path) : null
        ], 201);
    }

    public function destroy(Request $request, Vehicle $vehicle)
    {   
        $this->vehicleService->deleteVehicle($request->user(), $vehicle);
        return response()->noContent();
    }

    public function index(Request $request): JsonResponse
    {   
        $vehicles = $this->vehicleService->listVehicles($request->user());

        return response()->json([
            'status' => 'success',
            'vehicles' => $vehicles,
        ]);
    }

    public function show(Request $request, Vehicle $vehicle): JsonResponse
    {   
        $this->vehicleService->getVehicle($request->user(), $vehicle);

        return response()->json([
            'status' => 'success',
            'vehicle' => $vehicle,
        ]);
    }
}