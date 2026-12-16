<?php

namespace App\Services;

use App\Models\DriverState;
use App\Models\FleetUnit;
use App\Models\Order;

class FleetService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    /**
     * Водители, которые вышли на линию. Машины без смены на карту не попадают.
     *
     * @return array<int, array<string, mixed>>
     */
    public function onlineDrivers(): array
    {
        return DriverState::query()
            ->with(['user', 'vehicle.modeTransport'])
            ->where('is_online', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('vehicle_id')
            ->get()
            ->map(fn (DriverState $state) => $this->presentDriver($state))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function presentDriver(DriverState $state): ?array
    {
        $vehicle = $state->vehicle;
        $user = $state->user;
        if (!$vehicle || !$user || $state->latitude === null || $state->longitude === null) {
            return null;
        }

        $kind = $this->kindFromTransport($vehicle->modeTransport?->name);
        $busy = Order::query()
            ->where('driver_id', $user->id)
            ->whereIn('status', ['assigned', 'in_progress'])
            ->exists();
        $fresh = $state->location_updated_at && $state->location_updated_at->greaterThan(now()->subSeconds(30));

        return [
            'id' => $user->id,
            'plate' => $vehicle->vin_or_body_number,
            'model' => trim($vehicle->mark.' '.$vehicle->model),
            'kind' => $kind['kind'],
            'kind_label' => $vehicle->modeTransport?->name ?? $kind['label'],
            'image' => $kind['image'],
            'specs' => [$vehicle->modeTransport?->name ?? 'Спецтехника'],
            'price_label' => '',
            'landing_label' => '',
            'status' => $busy ? 'busy' : 'free',
            'lat' => round((float) $state->latitude, 6),
            'lon' => round((float) $state->longitude, 6),
            'bearing' => 0,
            'speed_kmh' => $busy && $fresh ? 25 : 0,
            'driver_name' => trim($user->name.' '.$user->surname),
            'driver_phone' => $user->phone,
        ];
    }

    /**
     * @return array{kind: string, label: string, image: string}
     */
    private function kindFromTransport(?string $name): array
    {
        return match ($name) {
            '5-тонник', 'Самосвал' => ['kind' => 'kamaz', 'label' => 'КамАЗ', 'image' => '/images/wagon.png'],
            'Трал' => ['kind' => 'trailer', 'label' => 'Фура', 'image' => '/images/truck.png'],
            'Экскаватор' => ['kind' => 'excavator', 'label' => 'Экскаватор', 'image' => '/images/fleet/excavator.svg'],
            'Манипулятор' => ['kind' => 'manipulator', 'label' => 'Манипулятор', 'image' => '/images/fleet/manipulator.svg'],
            'Эвакуатор' => ['kind' => 'evacuator', 'label' => 'Эвакуатор', 'image' => '/images/fleet/evacuator.svg'],
            'Трактор' => ['kind' => 'tractor', 'label' => 'Трактор', 'image' => '/images/fleet/tractor.svg'],
            'Пикап' => ['kind' => 'pickup', 'label' => 'Пикап', 'image' => '/images/fleet/pickup.svg'],
            default => ['kind' => 'gazelle', 'label' => 'Газель', 'image' => '/images/van.png'],
        };
    }

    public function payload(): array
    {
        return FleetUnit::query()
            ->orderBy('id')
            ->get()
            ->map(fn (FleetUnit $unit) => $this->present($unit))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function present(FleetUnit $unit): array
    {
        $place = FleetTrack::point($unit->route_key, $this->distance($unit));

        return [
            'id' => $unit->id,
            'plate' => $unit->plate,
            'model' => $unit->model,
            'kind' => $unit->kind,
            'kind_label' => $unit->kind_label,
            'image' => $unit->image,
            'specs' => $unit->specs ?? [],
            'price_label' => $unit->price_label,
            'landing_label' => $unit->landing_label,
            'status' => $unit->status,
            'lat' => round($place['lat'], 6),
            'lon' => round($place['lon'], 6),
            'bearing' => round($place['bearing'], 1),
            'speed_kmh' => $unit->isFree() ? 0 : $unit->cruise_speed_kmh,
        ];
    }

    public function book(FleetUnit $unit): FleetUnit
    {
        $place = FleetTrack::point($unit->route_key, $this->distance($unit));
        $length = max(1, FleetTrack::length($unit->route_key));
        $unit->fill([
            'status' => 'busy',
            'offset_meters' => fmod($this->distance($unit), $length),
            'motion_started_at' => now(),
            'latitude' => $place['lat'],
            'longitude' => $place['lon'],
            'bearing' => $place['bearing'],
        ])->save();

        return $unit->refresh();
    }

    public function release(FleetUnit $unit): FleetUnit
    {
        $distance = $this->distance($unit);
        $place = FleetTrack::point($unit->route_key, $distance);
        $length = max(1, FleetTrack::length($unit->route_key));
        $unit->fill([
            'status' => 'free',
            'offset_meters' => fmod($distance, $length),
            'motion_started_at' => null,
            'latitude' => $place['lat'],
            'longitude' => $place['lon'],
            'bearing' => $place['bearing'],
        ])->save();

        return $unit->refresh();
    }

    private function distance(FleetUnit $unit): float
    {
        $elapsed = 0;
        if (! $unit->isFree() && $unit->motion_started_at) {
            $elapsed = max(0, now()->getTimestamp() - $unit->motion_started_at->getTimestamp());
        }
        $speed = $unit->isFree() ? 0 : ($unit->cruise_speed_kmh / 3.6);

        return $unit->offset_meters + ($speed * $elapsed);
    }
}
