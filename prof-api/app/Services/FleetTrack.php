<?php

namespace App\Services;

class FleetTrack
{
    /** @var array<string, array{points: array<int, array{0: float, 1: float}>, cum: array<int, float>, length: float}>|null */
    private static ?array $cache = null;

    /**
     * @return array{lat: float, lon: float, bearing: float}
     */
    public static function point(string $routeKey, float $distanceMeters): array
    {
        $track = self::track($routeKey);
        $points = $track['points'];
        if ($points === [] || $track['length'] <= 0) {
            return ['lat' => 56.85281, 'lon' => 53.211, 'bearing' => 0];
        }

        $along = fmod($distanceMeters, $track['length']);
        if ($along < 0) {
            $along += $track['length'];
        }

        $high = 1;
        $cum = $track['cum'];
        while ($high < count($cum) && $cum[$high] < $along) {
            $high++;
        }
        $low = max(0, $high - 1);
        $start = $points[$low];
        $end = $points[min($high, count($points) - 1)];
        $span = max(1, $cum[min($high, count($cum) - 1)] - $cum[$low]);
        $ratio = min(1, max(0, ($along - $cum[$low]) / $span));
        $lat = $start[0] + ($end[0] - $start[0]) * $ratio;
        $lon = $start[1] + ($end[1] - $start[1]) * $ratio;
        $ahead = self::pointAt($track, fmod($along + 24, $track['length']));

        return [
            'lat' => $lat,
            'lon' => $lon,
            'bearing' => self::bearing($lat, $lon, $ahead['lat'], $ahead['lon']),
        ];
    }

    public static function length(string $routeKey): float
    {
        return self::track($routeKey)['length'];
    }

    /**
     * @return array{points: array<int, array{0: float, 1: float}>, cum: array<int, float>, length: float}
     */
    private static function track(string $routeKey): array
    {
        $routes = self::routes();
        $key = array_key_exists($routeKey, $routes) ? $routeKey : (string) array_key_first($routes);
        self::$cache ??= [];
        if (! isset(self::$cache[$key])) {
            $points = $routes[$key];
            $cum = [0.0];
            for ($index = 1; $index < count($points); $index++) {
                $cum[] = $cum[$index - 1] + self::meters(
                    $points[$index - 1][0],
                    $points[$index - 1][1],
                    $points[$index][0],
                    $points[$index][1],
                );
            }
            self::$cache[$key] = [
                'points' => $points,
                'cum' => $cum,
                'length' => $cum[array_key_last($cum)] ?? 0,
            ];
        }

        return self::$cache[$key];
    }

    /**
     * @return array<string, array<int, array{0: float, 1: float}>>
     */
    private static function routes(): array
    {
        /** @var array<string, array<int, array{0: float, 1: float}>> $routes */
        $routes = require database_path('data/fleet_routes.php');

        return $routes;
    }

    /**
     * @param  array{points: array<int, array{0: float, 1: float}>, cum: array<int, float>, length: float}  $track
     * @return array{lat: float, lon: float}
     */
    private static function pointAt(array $track, float $distance): array
    {
        $high = 1;
        while ($high < count($track['cum']) && $track['cum'][$high] < $distance) {
            $high++;
        }
        $point = $track['points'][min($high, count($track['points']) - 1)];

        return ['lat' => $point[0], 'lon' => $point[1]];
    }

    private static function meters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth = 6371000;
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dp = deg2rad($lat2 - $lat1);
        $dl = deg2rad($lon2 - $lon1);
        $h = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;

        return 2 * $earth * asin(min(1, sqrt($h)));
    }

    private static function bearing(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dl = deg2rad($lon2 - $lon1);
        $y = sin($dl) * cos($p2);
        $x = cos($p1) * sin($p2) - sin($p1) * cos($p2) * cos($dl);
        $degrees = rad2deg(atan2($y, $x));

        return fmod($degrees + 360, 360);
    }
}
