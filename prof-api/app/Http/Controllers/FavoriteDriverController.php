<?php

namespace App\Http\Controllers;

use App\Http\Requests\Favorite\ToggleFavoriteDriverRequest;
use App\Services\FavoriteDriverService;
use Illuminate\Http\JsonResponse;

class FavoriteDriverController extends Controller
{
    public function __construct(protected FavoriteDriverService $favoriteDriverService)
    {
    }

    public function store(ToggleFavoriteDriverRequest $request, $driverId): JsonResponse
    {
        $result = $this->favoriteDriverService->toggleFavorite(auth()->user(), (int) $driverId);

        return response()->json([
            'success' => true,
            'status' => count($result['attached']) > 0 ? 'added' : 'removed',
            'message' => count($result['attached']) > 0
                ? 'Водитель успешно добавлен в избранное.'
                : 'Водитель удален из избранного.',
        ]);
    }

    public function index(): JsonResponse
    {
        $favorites = $this->favoriteDriverService->listFavorites(auth()->user());

        return response()->json([
            'status' => 'success',
            'data' => $favorites,
        ]);
    }
}
