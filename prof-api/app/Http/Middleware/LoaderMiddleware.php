<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoaderMiddleware
{
    /**
     * Обработка входящего запроса.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Проверяем: пользователь авторизован (на всякий) и у него активная роль грузчика
        if ($request->user() && $request->user()->active_role === 'loader') {
            return $next($request); // Пропускаем в контроллер
        }

        // Если не грузчик — от ворот поворот ;)
        return response()->json([
            'status'  => 'error',
            'message' => 'Только пользователи с ролью "грузчик" могут выполнять это действие.'
        ], 403);
    }
}
