<?php

namespace App\Services;

use App\Interfaces\RoutingServiceInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OsrmRoutingService implements RoutingServiceInterface
{
    public function calculateRoute(array $from, array $to): array
    {
        // OSRM требует формат координат: долгота,широта
        $coordinates = sprintf('%s,%s;%s,%s', $from['lng'], $from['lat'], $to['lng'], $to['lat']);

        $url = "https://router.project-osrm.org/route/v1/driving/{$coordinates}";
        
        // Выполняем GET-запрос к OSRM API с таймаутом и отключенной проверкой SSL (ТОЛЬКО ДЛЯ РАЗРАБОТКИ!)
        $response = Http::timeout(10)
            ->withOptions([
                'verify' => false,  // Отключаем проверку SSL (ТОЛЬКО ДЛЯ РАЗРАБОТКИ!)
            ])
            ->get($url, [
                'overview' => 'false',
                'steps'    => 'false'
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Сервис маршрутизации OSRM вернул ошибку: ' . $response->body());
        }

        $payload = $response->json();

        if (empty($payload['routes'][0]['distance']) || empty($payload['routes'][0]['duration'])) {
            throw new RuntimeException('Не удалось проложить маршрут между точками.');
        }

        return [
            'distance_kilometers'  => (float) round($payload['routes'][0]['distance'] / 1000, 2),
            'duration_minutes' => (int) round($payload['routes'][0]['duration'] / 60), 
        ];
    }
}
