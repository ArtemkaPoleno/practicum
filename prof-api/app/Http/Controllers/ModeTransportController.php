<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModeTransport\CreateModeTransportRequest;
use App\Http\Requests\ModeTransport\UpdateModeTransportRequest;
use App\Services\ModeTransportService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class ModeTransportController extends Controller
{
    public function __construct(protected ModeTransportService $modeTransportService)
    {
    }

    public function store(CreateModeTransportRequest $request): JsonResponse
    {
        $mode = $this->modeTransportService->createModeTransport($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Вид техники и прайс-лист успешно созданы',
            'data' => $mode,
        ], 201);
    }

    public function update(UpdateModeTransportRequest $request, $id): JsonResponse
    {
        try {
            $mode = $this->modeTransportService->updateModeTransport($id, $request->validated());

            return response()->json([
                'status' => 'success',
                'message' => 'Вид техники и прайс-лист обновлены',
                'data' => $mode,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $this->modeTransportService->deleteModeTransport($id);

            return response()->json([
                'status' => 'success',
                'message' => 'Вид техники успешно удалён',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function index(): JsonResponse
    {
        $modes = $this->modeTransportService->listModeTransports();

        return response()->json([
            'status' => 'success',
            'data' => $modes,
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $mode = $this->modeTransportService->findModeTransport($id);

        return response()->json([
            'status' => 'success',
            'data' => $mode,
        ], 200);
    }
}
