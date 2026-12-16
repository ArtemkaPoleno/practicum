<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException; // <-- Важный импорт для 404
use Illuminate\Http\Request;                                      // <-- Важный импорт для реквеста

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'driver' => \App\Http\Middleware\DriverMiddleware::class,
            'customer' => \App\Http\Middleware\CustomerMiddleware::class,
            'loader' => \App\Http\Middleware\LoaderMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        
        // Обработка ошибки авторизации (401)
        $exceptions->render(function (AuthenticationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Вы не авторизованы. Пожалуйста, войдите в систему.'
            ], 401);
        });

        // Обработка ошибки "Модель или страница не найдена" (404)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('fleet*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Запрашиваемый ресурс или техника не найдена в системе.',
                ], 404);
            }
        });

    })
    ->create();
