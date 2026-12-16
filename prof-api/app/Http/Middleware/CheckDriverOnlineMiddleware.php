<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckDriverOnlineMiddleware
{
    /**
     * Обработка входящего запроса.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Необходима авторизация',
            ], 401);
        }

        if ($request->user() && $request->user()->active_role === 'driver' && !$user->is_online()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Сначала выйдите на линию',
            ], 403);
        }

        return $next($request);
    }
}
