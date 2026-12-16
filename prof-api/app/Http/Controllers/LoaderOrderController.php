<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use LogicException;
use RuntimeException;

class LoaderOrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    /**
     * Список заказов, где заказчику нужны грузчики (поиск + отклики).
     */
    public function index(): JsonResponse
    {
        $orders = $this->orderService->listOrdersForUser(auth()->user());

        return response()->json([
            'status' => 'success',
            'data' => $orders,
        ], 200);
    }

    /**
     * Архив выполненных и отменённых заказов грузчика.
     */
    public function archive(): JsonResponse
    {
        $orders = $this->orderService->archiveOrdersForUser(auth()->user());

        return response()->json([
            'status' => 'success',
            'data' => $orders,
        ], 200);
    }

    /**
     * Отклик грузчика на заявку заказчика («взять заказ»).
     */
    public function update($id): JsonResponse
    {
        try {
            $order = $this->orderService->claimLoader(auth()->user(), (int) $id);

            return response()->json([
                'status' => 'success',
                'message' => 'Вы откликнулись на заявку. Свяжитесь с заказчиком.',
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
}
