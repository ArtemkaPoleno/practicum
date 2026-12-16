<?php

namespace App\Services;

use App\Interfaces\RoutingServiceInterface;
use App\Models\FleetUnit;
use App\Models\ModeTransport;
use App\Models\Order;
use App\Models\PriceList;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;
use Throwable;

class OrderService
{
    public function __construct(
        protected RoutingServiceInterface $routingService,
        protected FleetService $fleetService,
    ) {
    }

    protected function isDriver(User $user): bool
    {
        return $user->active_role === 'driver';
    }

    protected function isCustomer(User $user): bool
    {
        return $user->active_role === 'customer';
    }

    public function updateOrder(User $user, int $id, array $data): Order
    {
        $order = Order::findOrFail($id);

        if ($user->active_role === 'customer') {
            return $this->updateCustomerOrder($user, $order, $data);
        }

        if ($user->active_role === 'driver') {
            return $this->updateDriverOrder($user, $order, $data);
        }

        if ($user->active_role === 'loader') {
            return $this->claimLoader($user, $order);
        }

        throw new LogicException('У вас нет доступа к изменению заказа.');
    }

    public function createOrder(User $user, array $data): Order
    {
        $singleLocation = filter_var($data['single_location'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $cargoType = $data['cargo_type'] ?? 'consolidated';
        $routeToData = $this->resolveRouteToData($data, $singleLocation);
        $fleetUnit = $this->reserveFleetUnit($data['fleet_unit_id'] ?? null);

        $routeInfo = $this->routeOrEstimate(
            $this->buildCoordinates($data, 'route_from'),
            $this->buildCoordinates($routeToData, 'route_to')
        );

        $priceList = $this->resolvePriceList($data['mode_transport_id']);

        $price = $this->calculatePrice(
            $routeInfo['distance_kilometers'],
            $routeInfo['duration_minutes'],
            $priceList,
            $data['pricing_zone'] ?? null,
            $data['time_segment'] ?? null
        );

        $cargoSurcharge = $this->calculateCargoSurcharge($price, $cargoType);
        $price += $cargoSurcharge;

        return DB::transaction(function () use ($user, $data, $cargoType, $singleLocation, $routeToData, $routeInfo, $price, $cargoSurcharge, $fleetUnit) {
            $order = Order::create([
            'client_id' => $user->id,
            'mode_transport_id' => $data['mode_transport_id'],
            'fleet_unit_id' => $fleetUnit?->id,
            'cargo_name' => $data['cargo_name'],
            'cargo_type' => $cargoType,
            'single_location' => $singleLocation,
            'route_from' => $data['route_from'] ?? null,
            'route_to' => $routeToData['route_to'] ?? null,
            'route_from_lat' => (float) $data['route_from_lat'],
            'route_from_lng' => (float) $data['route_from_lng'],
            'route_to_lat' => (float) $routeToData['route_to_lat'],
            'route_to_lng' => (float) $routeToData['route_to_lng'],
            'distance_kilometers' => $routeInfo['distance_kilometers'],
            'duration_minutes' => $routeInfo['duration_minutes'],
            'price_rub' => $price + $this->loaderFee((int) ($data['loaders_count'] ?? 0)),
            'cargo_surcharge_rub' => $cargoSurcharge,
            'loaders_count' => (int) ($data['loaders_count'] ?? 0),
            'loader_service' => $data['loader_service'] ?? null,
            'status' => 'searching',
            ]);

            if ($fleetUnit) {
                $this->fleetService->book($fleetUnit);
            }

            return $order;
        });
    }

    public function listOrdersForUser(User $user): Collection
    {
        $activeRole = $user->active_role;
        $query = Order::with(['client', 'driver.driverState', 'vehicle.modeTransport', 'loader'])->orderBy('created_at', 'desc');

        if ($activeRole === 'admin') {
            return $query->get();
        }

        if ($activeRole === 'driver') {
            $vehicleTypeIds = $user->vehicles()->pluck('mode_transports_id')->filter()->unique()->toArray();

            $driverOrders = $query->whereIn('status', ['offered', 'assigned', 'in_progress'])
                ->where('driver_id', $user->id)
                ->get();

            $searchingOrders = Order::with(['client', 'driver.driverState', 'vehicle.modeTransport', 'loader'])
                ->where('status', 'searching')
                ->when(!empty($vehicleTypeIds), function ($query) use ($vehicleTypeIds) {
                    $query->whereIn('mode_transport_id', $vehicleTypeIds);
                })
                ->orderBy('created_at', 'desc')
                ->get();

            return $driverOrders->concat($searchingOrders)->sortByDesc('created_at')->values();
        }

        if ($activeRole === 'customer') {
            return $query->whereIn('status', ['searching', 'offered', 'assigned', 'in_progress'])
                ->where('client_id', $user->id)
                ->get();
        }

        if ($activeRole === 'loader') {
            // Витрина поиска: свободные заявки с грузчиками + уже принятые этим грузчиком
            return $query->where('loaders_count', '>', 0)
                ->whereIn('status', ['searching', 'offered', 'assigned', 'in_progress'])
                ->where(function ($builder) use ($user) {
                    $builder->whereNull('loader_id')->orWhere('loader_id', $user->id);
                })
                ->get();
        }

        return collect();
    }

    public function archiveOrdersForUser(User $user): Collection
    {
        $activeRole = $user->active_role;
        $query = Order::with(['client', 'driver.driverState', 'vehicle.modeTransport', 'loader'])->orderBy('created_at', 'desc');

        if ($activeRole === 'admin') {
            return $query->whereIn('status', ['completed', 'cancelled'])->get();
        }

        if ($activeRole === 'driver') {
            return $query->whereIn('status', ['completed', 'cancelled'])
                ->where('driver_id', $user->id)
                ->get();
        }

        if ($activeRole === 'customer') {
            return $query->whereIn('status', ['completed', 'cancelled'])
                ->where('client_id', $user->id)
                ->get();
        }

        if ($activeRole === 'loader') {
            return $query->where('loader_id', $user->id)
                ->whereIn('status', ['completed', 'cancelled'])
                ->get();
        }

        return collect();
    }

    protected function reserveFleetUnit(mixed $fleetUnitId): ?FleetUnit
    {
        if (!$fleetUnitId) {
            return null;
        }

        $unit = FleetUnit::find($fleetUnitId);
        if (!$unit || !$unit->isFree()) {
            throw new RuntimeException('Эта техника уже занята. Выберите другую на карте.');
        }

        return $unit;
    }

    /**
     * @param  array{lat: float, lng: float}  $from
     * @param  array{lat: float, lng: float}  $to
     * @return array{distance_kilometers: float, duration_minutes: int}
     */
    protected function routeOrEstimate(array $from, array $to): array
    {
        try {
            return $this->routingService->calculateRoute($from, $to);
        } catch (Throwable) {
            $kilometers = $this->straightKilometers($from, $to) * 1.3;

            return [
                'distance_kilometers' => max(1, round($kilometers, 2)),
                'duration_minutes' => max(10, (int) round($kilometers / 35 * 60)),
            ];
        }
    }

    /**
     * @param  array{lat: float, lng: float}  $from
     * @param  array{lat: float, lng: float}  $to
     */
    protected function straightKilometers(array $from, array $to): float
    {
        $earth = 6371;
        $lat1 = deg2rad($from['lat']);
        $lat2 = deg2rad($to['lat']);
        $dLat = deg2rad($to['lat'] - $from['lat']);
        $dLng = deg2rad($to['lng'] - $from['lng']);
        $h = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;

        return 2 * $earth * asin(min(1, sqrt($h)));
    }

    protected function releaseFleet(Order $order): void
    {
        if (!$order->fleet_unit_id) {
            return;
        }

        $unit = FleetUnit::find($order->fleet_unit_id);
        if ($unit && !$unit->isFree()) {
            $this->fleetService->release($unit);
        }
    }

    protected function loaderFee(int $count): int
    {
        if ($count < 1) {
            return 0;
        }

        $tariff = PriceList::query()->where('category', 'loaders')->first();
        $perPerson = (int) round((float) ($tariff->minimal_price ?? 165));

        return $perPerson * $count;
    }

    protected function claimDriver(User $user, Order $order, array $data): Order
    {
        $vehicleId = $data['vehicle_id'] ?? $user->driverState?->vehicle_id;
        $vehicle = $user->vehicles()->find($vehicleId);
        if (!$vehicle) {
            throw new RuntimeException('Выберите машину, на которой принимаете заказ.');
        }
        if (!is_null($order->mode_transport_id) && (int) $vehicle->mode_transports_id !== (int) $order->mode_transport_id) {
            throw new RuntimeException('Ваша машина не подходит под этот заказ.');
        }

        $updated = Order::query()
            ->whereKey($order->id)
            ->where('status', 'searching')
            ->whereNull('driver_id')
            ->update([
                'driver_id' => $user->id,
                'vehicle_id' => $vehicle->id,
                'status' => 'assigned',
                'updated_at' => now(),
            ]);
        if ($updated !== 1) {
            throw new RuntimeException('Заказ уже принял другой водитель.');
        }

        $user->driverState()?->update(['status' => 'busy']);

        return $order->fresh(['client', 'driver.driverState', 'vehicle.modeTransport', 'loader']);
    }

    protected function claimLoader(User $user, Order|int $order): Order
    {
        if (is_int($order)) {
            $order = Order::findOrFail($order);
        }

        if ((int) $order->loaders_count < 1) {
            throw new LogicException('В этом заказе грузчики не нужны.');
        }

        $updated = Order::query()
            ->whereKey($order->id)
            ->whereNull('loader_id')
            ->where('loaders_count', '>', 0)
            ->update([
                'loader_id' => $user->id,
                'updated_at' => now(),
            ]);
        if ($updated !== 1) {
            throw new RuntimeException('Этих грузчиков уже назначили другому.');
        }

        return $order->fresh(['client', 'driver.driverState', 'vehicle.modeTransport', 'loader']);
    }

    protected function resolvePriceList(int $modeTransportId): PriceList
    {
        $transport = ModeTransport::findOrFail($modeTransportId);

        $priceList = $transport->priceLists()->first();

        if (!$priceList) {
            throw new RuntimeException('Для выбранного вида техники не найден прайс-лист.');
        }

        return $priceList;
    }

    protected function buildCoordinates(array $data, string $prefix): array
    {
        return [
            'lat' => (float) $data["{$prefix}_lat"],
            'lng' => (float) $data["{$prefix}_lng"],
        ];
    }

    protected function resolveRouteToData(array $data, bool $singleLocation): array
    {
        if ($singleLocation) {
            return [
                'route_to' => $data['route_to'] ?? $data['route_from'],
                'route_to_lat' => $data['route_to_lat'] ?? $data['route_from_lat'],
                'route_to_lng' => $data['route_to_lng'] ?? $data['route_from_lng'],
            ];
        }

        return [
            'route_to' => $data['route_to'],
            'route_to_lat' => $data['route_to_lat'],
            'route_to_lng' => $data['route_to_lng'],
        ];
    }

    protected function calculateCargoSurcharge(int $price, string $cargoType): int
    {
        if ($cargoType === 'non_consolidated') {
            return 300;
        }

        return 0;
    }

    protected function updateDriverOrder(User $user, Order $order, array $data): Order
    {
        if (!isset($data['status'])) {
            throw new LogicException('Водителю разрешено только изменять статус заказа.');
        }

        if ($data['status'] === 'assigned' && $order->status === 'searching') {
            return $this->claimDriver($user, $order, $data);
        }

        if ($data['status'] === 'offered' && $order->status === 'searching') {
            if (empty($data['vehicle_id'])) {
                throw new RuntimeException('Для предложения цены необходимо указать ID техники.');
            }

            if (!isset($data['offer_price_rub'])) {
                throw new RuntimeException('Для предложения цены необходимо указать сумму предложения.');
            }

            $vehicle = $user->vehicles()->find($data['vehicle_id']);

            if (!$vehicle) {
                throw new RuntimeException('Указанная техника не найдена в вашем профиле.');
            }

            if (!is_null($order->mode_transport_id) && $vehicle->mode_transports_id !== $order->mode_transport_id) {
                throw new RuntimeException('Выбранная техника не соответствует требуемой категории заказа.');
            }

            $order->update([
                'driver_id' => $user->id,
                'vehicle_id' => $data['vehicle_id'],
                'offer_price_rub' => (int) $data['offer_price_rub'],
                'offer_duration_minutes' => isset($data['offer_duration_minutes']) ? (int) $data['offer_duration_minutes'] : null,
                'status' => 'offered',
            ]);

            return $order;
        }

        if ($data['status'] === 'in_progress' && $order->status === 'assigned' && $order->driver_id === $user->id) {
            $order->update(['status' => 'in_progress']);

            return $order;
        }

        if ($data['status'] === 'completed' && $order->driver_id === $user->id) {
            $order->update(['status' => 'completed']);
            $this->releaseFleet($order);
            $user->driverState()?->update(['status' => 'available']);

            return $order;
        }

        throw new LogicException('Вы не можете совершить это действие с заказом.');
    }

    protected function updateCustomerOrder(User $user, Order $order, array $data): Order
    {
        if ($order->client_id !== $user->id) {
            throw new LogicException('У вас нет доступа к изменению этого заказа.');
        }

        if (!isset($data['status'])) {
            throw new LogicException('Вы должны указать новый статус заказа.');
        }

        if ($data['status'] === 'assigned') {
            if ($order->status !== 'offered') {
                throw new LogicException('Нельзя принять предложение, если оно не находится в состоянии предложено.');
            }

            $order->update([
                'status' => 'assigned',
                'price_rub' => $order->offer_price_rub ?? $order->price_rub,
                'duration_minutes' => $order->offer_duration_minutes ?? $order->duration_minutes,
            ]);

            return $order;
        }

        if ($data['status'] === 'searching' && $order->status === 'offered') {
            $order->update([
                'status' => 'searching',
                'driver_id' => null,
                'vehicle_id' => null,
                'offer_price_rub' => null,
                'offer_duration_minutes' => null,
            ]);

            return $order;
        }

        if ($data['status'] === 'cancelled') {
            $order->update(['status' => 'cancelled']);
            $this->releaseFleet($order);

            return $order;
        }

        if ($data['status'] === 'paid' && $order->status === 'completed') {
            $order->update(['paid_at' => now()]);

            return $order;
        }

        throw new LogicException('Вы не можете самостоятельно назначать этот статус заказа.');
    }

    protected function calculatePrice(float $distanceKm, int $durationMinutes, PriceList $priceList, ?string $pricingZone, ?string $timeSegment): int
    {   
        $baseFare = (float) ($priceList->landing_price ?? 0);
        $distanceFee = 0;
        $timeFee = 0;

        if (!is_null($priceList->price_per_km)) {
            $distanceFee = round($distanceKm * $priceList->price_per_km, 2);
        }

        if (!is_null($priceList->price_per_minute)) {
            $effectiveMinutes = $durationMinutes;
            if (!is_null($priceList->min_time_minutes)) {
                $effectiveMinutes = max($durationMinutes, $priceList->min_time_minutes);
            }
            $timeFee = round($effectiveMinutes * $priceList->price_per_minute, 2);
        }

        $billingMode = $priceList->billing_mode ?? 'distance';
        return $this->formatBillingResult($billingMode, $baseFare, $distanceFee, $timeFee, $priceList, $pricingZone, $timeSegment);
    }

    protected function formatBillingResult(string $billingMode, float $baseFare, float $distanceFee, float $timeFee, PriceList $priceList, ?string $pricingZone, ?string $timeSegment): int
    {
        switch ($billingMode) {
            case 'time':
                $calculatedPrice = $baseFare + $timeFee;
                break;
            case 'distance_or_time':
                $calculatedPrice = $baseFare + max($distanceFee, $timeFee);
                break;
            case 'fixed':
                $calculatedPrice = (float) ($priceList->minimal_price ?? $baseFare);
                break;
            default:
                $calculatedPrice = $baseFare + $distanceFee;
                break;
        }

        $coefficient = 1.0;
        if (!empty($priceList->urban_coefficient) && $pricingZone === 'city') {
            $coefficient *= $priceList->urban_coefficient;
        }

        if (!empty($priceList->suburban_coefficient) && $pricingZone === 'out_of_city') {
            $coefficient *= $priceList->suburban_coefficient;
        }

        if (!empty($priceList->peak_coefficient) && $timeSegment === 'peak') {
            $coefficient *= $priceList->peak_coefficient;
        }

        $calculatedPrice = ceil($calculatedPrice * $coefficient);

        return max((float) ($priceList->minimal_price ?? 0), $calculatedPrice);
    }
}
