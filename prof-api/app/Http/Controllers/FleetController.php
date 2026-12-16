<?php

namespace App\Http\Controllers;

use App\Models\FleetUnit;
use App\Services\FleetService;
use Illuminate\Http\JsonResponse;

class FleetController extends Controller
{
    public function index(FleetService $fleet): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $fleet->onlineDrivers(),
        ]);
    }

    public function book(FleetUnit $fleetUnit, FleetService $fleet): JsonResponse
    {
        if (! $fleetUnit->isFree()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Техника уже занята.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Техника занята.',
            'data' => $fleet->present($fleet->book($fleetUnit)),
        ]);
    }

    public function release(FleetUnit $fleetUnit, FleetService $fleet): JsonResponse
    {
        if ($fleetUnit->isFree()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Техника и так свободна.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Техника снова свободна.',
            'data' => $fleet->present($fleet->release($fleetUnit)),
        ]);
    }
}
