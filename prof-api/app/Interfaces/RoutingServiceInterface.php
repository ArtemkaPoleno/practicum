<?php

namespace App\Interfaces;

interface RoutingServiceInterface
{
    /**
     * Проложить маршрут между двумя точками.
     * 
     * @param array $from ['lat' => float, 'lng' => float]
     * @param array $to   ['lat' => float, 'lng' => float]
     * @return array      ['distance_meters' => int, 'duration_seconds' => int]
     */
    public function calculateRoute(array $from, array $to): array;
}
