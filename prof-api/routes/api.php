<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\FleetController;
use App\Http\Controllers\DriverLineController;
use App\Http\Controllers\DriverOrderController;
use App\Http\Controllers\LoaderOrderController;
use App\Http\Controllers\ModeTransportController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\FavoriteDriverController;
use App\Http\Controllers\PriceListController;
use App\Http\Controllers\RoleController;
use App\Http\Middleware\CheckDriverOnlineMiddleware;
use Illuminate\Support\Facades\Route;

// ==================== Публичные маршруты ====================
// Авторизация
Route::post('/user/register', [UserController::class, 'register']);
Route::post('/user/login', [UserController::class, 'login']);

// Просмотр видов техники
Route::apiResource('mode-transports', ModeTransportController::class)->only(['index', 'show']);

Route::get('/price-list', [PriceListController::class, 'index']);
Route::get('/reviews', [ReviewController::class, 'index']);

// Техника на карте: координаты, статус и карточка машины
Route::get('/fleet', [FleetController::class, 'index']);
Route::post('/fleet/{fleetUnit}/book', [FleetController::class, 'book']);
Route::post('/fleet/{fleetUnit}/release', [FleetController::class, 'release']);

// Статьи
Route::apiResource('articles', ArticleController::class)->only(['index', 'show']);

// ==================== Защищённые маршруты (требуют токен) ====================
Route::middleware('auth:sanctum')->group(function () {
    // Профиль пользователя
    Route::post('/user/logout', [UserController::class, 'logout']);
    Route::get('/user', [UserController::class, 'profile']);
    Route::delete('/user', [UserController::class, 'destroy']);
    Route::put('/user', [UserController::class, 'update']);
    Route::post('/user/avatar', [UserController::class, 'uploadAvatar']);

    // Сменить роль
    Route::post('/user/switch-role', [RoleController::class, 'switchRole']);
    
    // Управление машинами (Только для водителей)
    Route::middleware('driver')->group(function () {
        Route::apiResource('vehicles', VehicleController::class)->except(['update']); 
    });
    
    // Заказы
    Route::get('/orders/archive', [OrderController::class, 'archive']);

    Route::middleware(CheckDriverOnlineMiddleware::class)->group(function () {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::put('/orders/{order}', [OrderController::class, 'update']);
    });

    Route::middleware('customer')->group(function () {
        Route::post('/orders', [OrderController::class, 'store']);
    });

    // Заказы для водителей, доступные только если водитель на линии
    Route::middleware(['driver', CheckDriverOnlineMiddleware::class])->prefix('driver')->group(function () {
        Route::get('/orders', [DriverOrderController::class, 'index']);
        Route::put('/orders/{order}', [DriverOrderController::class, 'update']);
    });

    // Выход на линию (водитель)
    Route::middleware('driver')->group(function () {
        Route::post('/driver/toggle-line', [DriverLineController::class, 'toggleLine']);
        Route::post('/driver/update-gps', [DriverLineController::class, 'updateCoordinates']);
    });

    // Заявки на услуги грузчиков: поиск и отклик (грузчик)
    Route::middleware('loader')->prefix('loader')->group(function () {
        Route::get('/orders', [LoaderOrderController::class, 'index']);
        Route::get('/orders/archive', [LoaderOrderController::class, 'archive']);
        Route::put('/orders/{order}', [LoaderOrderController::class, 'update']);
    });

    // Управление статьями и отзывами
    Route::apiResource('articles', ArticleController::class)->except(['index', 'show']);
    Route::apiResource('reviews', ReviewController::class)->only(['store']);
    
    // Управление видами техники (Только для admin)
    Route::middleware('admin')->group(function () {
        Route::apiResource('mode-transports', ModeTransportController::class)->except(['index', 'show']);
    });

    // Добавление водителей в избранное
    Route::middleware('customer')->group(function () {
        Route::get('/drivers', [FavoriteDriverController::class, 'index']);
        Route::post('/drivers/{driverId}/toggle', [FavoriteDriverController::class, 'store']);
    });
});
