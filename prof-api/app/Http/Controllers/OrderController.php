<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use LogicException;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createOrder($request->user(), $request->validated());

            return response()->json([
                'status' => 'success',
                'message' => 'Заказ успешно создан и опубликован для водителей',
                'order' => $order,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function update(UpdateOrderRequest $request, $id): JsonResponse
    {
        try {
            $order = $this->orderService->updateOrder($request->user(), $id, $request->validated());

            return response()->json([
                'status' => 'success',
                'message' => 'Данные заказа успешно обновлены!',
                'order' => $order,
            ]);
        } catch (LogicException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function index(): JsonResponse
    {
        $orders = $this->orderService->listOrdersForUser(auth()->user());

        return response()->json([
            'status' => 'success',
            'data' => $orders,
        ], 200);
    }

    public function archive(): JsonResponse
    {
        $orders = $this->orderService->archiveOrdersForUser(auth()->user());

        return response()->json([
            'status' => 'success',
                'data' => $orders,
            ], 200);
    }
}
