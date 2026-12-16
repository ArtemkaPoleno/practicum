<?php

namespace Tests\Feature;

use App\Interfaces\RoutingServiceInterface;
use App\Models\DriverState;
use App\Models\ModeTransport;
use App\Models\Order;
use App\Models\PriceList;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiOrderTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_customer_can_create_order(): void
    {
        $this->createRole('customer');

        $user = User::create([
            'surname' => 'Клиент',
            'name' => 'Пётр',
            'phone' => '+79990000040',
            'password' => Hash::make('password'),
        ]);
        $user->roles()->attach(Role::where('name', 'customer')->first()->id);

        $this->instance(RoutingServiceInterface::class, new class implements RoutingServiceInterface {
            public function calculateRoute(array $from, array $to): array
            {
                return [
                    'distance_kilometers' => 10,
                    'duration_minutes' => 20,
                ];
            }
        });

        $transport = ModeTransport::create([ 'name' => 'Газель', 'characteristics' => [] ]);

        PriceList::create([
            'mode_transport_id' => $transport->id,
            'category' => 'test_van_rate',
            'name' => 'Тестовый тариф',
            'price_per_km' => 50,
            'landing_price' => 500,
            'minimal_price' => 1000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/orders', [
                'cargo_name' => 'Песок',
                'cargo_type' => 'non_consolidated',
                'weight_kg' => 500,
                'mode_transport_id' => $transport->id,
                'route_from' => 'Москва',
                'route_to' => 'Подмосковье',
                'route_from_lat' => 55.7558,
                'route_from_lng' => 37.6176,
                'route_to_lat' => 55.7512,
                'route_to_lng' => 37.6186,
            ]);

        $response->assertStatus(201)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('orders', [
            'client_id' => $user->id,
            'cargo_name' => 'Песок',
            'cargo_surcharge_rub' => 300,
        ]);
    }

    public function test_customer_can_create_single_location_order(): void
    {
        $this->createRole('customer');

        $user = User::create([
            'surname' => 'Клиент',
            'name' => 'Елена',
            'phone' => '+79990000043',
            'password' => Hash::make('password'),
        ]);
        $user->roles()->attach(Role::where('name', 'customer')->first()->id);

        $this->instance(RoutingServiceInterface::class, new class implements RoutingServiceInterface {
            public function calculateRoute(array $from, array $to): array
            {
                return [
                    'distance_kilometers' => 0,
                    'duration_minutes' => 0,
                ];
            }
        });

        $transport = ModeTransport::create([ 'name' => 'Трактор', 'characteristics' => [] ]);

        PriceList::create([
            'mode_transport_id' => $transport->id,
            'category' => 'test_tractor_rate',
            'name' => 'Тестовый трактор',
            'price_per_km' => 0,
            'landing_price' => 500,
            'minimal_price' => 500,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/orders', [
                'cargo_name' => 'Починка',
                'cargo_type' => 'consolidated',
                'single_location' => true,
                'weight_kg' => 0,
                'mode_transport_id' => $transport->id,
                'route_from' => 'Клиентская точка',
                'route_from_lat' => 55.7558,
                'route_from_lng' => 37.6176,
            ]);

        $response->assertStatus(201)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('orders', [
            'client_id' => $user->id,
            'cargo_name' => 'Починка',
            'single_location' => true,
            'route_to' => 'Клиентская точка',
        ]);
    }

    public function test_customer_can_view_own_orders_and_archive(): void
    {
        $role = $this->createRole('customer');

        $user = User::create([
            'surname' => 'Клиент',
            'name' => 'Анна',
            'phone' => '+79990000041',
            'password' => Hash::make('password'),
        ]);
        $user->roles()->attach($role->id);

        Order::create([
            'client_id' => $user->id,
            'cargo_name' => 'Груз 1',
            'weight_kg' => 100,
            'route_from' => 'A',
            'route_to' => 'B',
            'route_from_lat' => 55.0,
            'route_from_lng' => 37.0,
            'route_to_lat' => 56.0,
            'route_to_lng' => 38.0,
            'distance_kilometers' => 5,
            'duration_minutes' => 10,
            'status' => 'searching',
        ]);

        Order::create([
            'client_id' => $user->id,
            'cargo_name' => 'Груз 2',
            'weight_kg' => 200,
            'route_from' => 'C',
            'route_to' => 'D',
            'route_from_lat' => 55.5,
            'route_from_lng' => 37.5,
            'route_to_lat' => 56.5,
            'route_to_lng' => 38.5,
            'distance_kilometers' => 20,
            'duration_minutes' => 40,
            'status' => 'completed',
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/orders/archive');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->assertJsonCount(1, 'data');
    }

    public function test_customer_can_cancel_order(): void
    {
        $role = $this->createRole('customer');

        $user = User::create([
            'surname' => 'Клиент',
            'name' => 'Сергей',
            'phone' => '+79990000042',
            'password' => Hash::make('password'),
        ]);
        $user->roles()->attach($role->id);

        $order = Order::create([
            'client_id' => $user->id,
            'cargo_name' => 'Товар',
            'weight_kg' => 50,
            'route_from' => 'X',
            'route_to' => 'Y',
            'route_from_lat' => 55.1,
            'route_from_lng' => 37.1,
            'route_to_lat' => 55.2,
            'route_to_lng' => 37.2,
            'distance_kilometers' => 15,
            'duration_minutes' => 30,
            'status' => 'searching',
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/orders/{$order->id}", [
                'status' => 'cancelled',
            ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_driver_sees_only_matching_transport_category_orders(): void
    {
        $driverRole = $this->createRole('driver');
        $customerRole = $this->createRole('customer');

        $driver = User::create([
            'surname' => 'Водитель',
            'name' => 'Дима',
            'phone' => '+79990000050',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $transportA = ModeTransport::create([ 'name' => 'Газель', 'characteristics' => [] ]);
        $transportB = ModeTransport::create([ 'name' => '5-тонник', 'characteristics' => [] ]);

        PriceList::create([
            'mode_transport_id' => $transportA->id,
            'category' => 'test_van_rate_a',
            'name' => 'Тест Газель',
            'price_per_km' => 50,
            'landing_price' => 500,
            'minimal_price' => 1000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        PriceList::create([
            'mode_transport_id' => $transportB->id,
            'category' => 'test_van_rate_b',
            'name' => 'Тест 5-тонник',
            'price_per_km' => 80,
            'landing_price' => 700,
            'minimal_price' => 2000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'mode_transports_id' => $transportA->id,
            'mark' => 'GAZ',
            'model' => 'Gazelle',
            'vin_or_body_number' => 'VIN123',
            'status' => 'active',
        ]);

        DriverState::create([
            'user_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'is_online' => true,
        ]);

        $customer = User::create([
            'surname' => 'Клиент',
            'name' => 'Олег',
            'phone' => '+79990000051',
            'password' => Hash::make('password'),
        ]);
        $customer->roles()->attach($customerRole->id);

        Order::create([
            'client_id' => $customer->id,
            'mode_transport_id' => $transportA->id,
            'cargo_name' => 'Груз А',
            'route_from' => 'A',
            'route_to' => 'B',
            'route_from_lat' => 55.0,
            'route_from_lng' => 37.0,
            'route_to_lat' => 56.0,
            'route_to_lng' => 38.0,
            'distance_kilometers' => 5,
            'duration_minutes' => 10,
            'status' => 'searching',
        ]);

        Order::create([
            'client_id' => $customer->id,
            'mode_transport_id' => $transportB->id,
            'cargo_name' => 'Груз Б',
            'route_from' => 'C',
            'route_to' => 'D',
            'route_from_lat' => 55.5,
            'route_from_lng' => 37.5,
            'route_to_lat' => 56.5,
            'route_to_lng' => 38.5,
            'distance_kilometers' => 10,
            'duration_minutes' => 20,
            'status' => 'searching',
        ]);

        $token = $driver->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Груз А', $response->json('data')[0]['cargo_name']);
    }

    public function test_driver_can_offer_price_for_order(): void
    {
        $driverRole = $this->createRole('driver');
        $customerRole = $this->createRole('customer');

        $driver = User::create([
            'surname' => 'Водитель',
            'name' => 'Алексей',
            'phone' => '+79990000053',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $transport = ModeTransport::create([ 'name' => 'Газель', 'characteristics' => [] ]);

        PriceList::create([
            'mode_transport_id' => $transport->id,
            'category' => 'test_van_rate_x',
            'name' => 'Тест Газель X',
            'price_per_km' => 50,
            'landing_price' => 500,
            'minimal_price' => 1000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'mode_transports_id' => $transport->id,
            'mark' => 'GAZ',
            'model' => 'Gazelle',
            'vin_or_body_number' => 'VIN200',
            'status' => 'active',
        ]);

        $customer = User::create([
            'surname' => 'Клиент',
            'name' => 'Виталий',
            'phone' => '+79990000054',
            'password' => Hash::make('password'),
        ]);
        $customer->roles()->attach($customerRole->id);

        $order = Order::create([
            'client_id' => $customer->id,
            'mode_transport_id' => $transport->id,
            'cargo_name' => 'Груз Д',
            'route_from' => 'A',
            'route_to' => 'B',
            'route_from_lat' => 55.0,
            'route_from_lng' => 37.0,
            'route_to_lat' => 56.0,
            'route_to_lng' => 38.0,
            'distance_kilometers' => 5,
            'duration_minutes' => 10,
            'status' => 'searching',
        ]);

        $token = $driver->createToken('test-token')->plainTextToken;

        DriverState::create([
            'user_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'is_online' => true,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/driver/orders/{$order->id}", [
                'status' => 'offered',
                'vehicle_id' => $vehicle->id,
                'offer_price_rub' => 3000,
                'offer_duration_minutes' => 15,
            ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'offered',
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'offer_price_rub' => 3000,
            'offer_duration_minutes' => 15,
        ]);
    }

    public function test_customer_can_accept_driver_offer(): void
    {
        $driverRole = $this->createRole('driver');
        $customerRole = $this->createRole('customer');

        $driver = User::create([
            'surname' => 'Водитель',
            'name' => 'Игорь',
            'phone' => '+79990000055',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $transport = ModeTransport::create([ 'name' => 'Газель', 'characteristics' => [] ]);

        $priceList = PriceList::create([
            'mode_transport_id' => $transport->id,
            'category' => 'test_van_rate_y',
            'name' => 'Тест Газель Y',
            'price_per_km' => 50,
            'landing_price' => 500,
            'minimal_price' => 1000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'mode_transports_id' => $transport->id,
            'mark' => 'GAZ',
            'model' => 'Gazelle',
            'vin_or_body_number' => 'VIN201',
            'status' => 'active',
        ]);

        $customer = User::create([
            'surname' => 'Клиент',
            'name' => 'Ирина',
            'phone' => '+79990000056',
            'password' => Hash::make('password'),
        ]);
        $customer->roles()->attach($customerRole->id);

        $order = Order::create([
            'client_id' => $customer->id,
            'driver_id' => $driver->id,
            'mode_transport_id' => $transport->id,
            'vehicle_id' => $vehicle->id,
            'cargo_name' => 'Груз Е',
            'route_from' => 'A',
            'route_to' => 'B',
            'route_from_lat' => 55.0,
            'route_from_lng' => 37.0,
            'route_to_lat' => 56.0,
            'route_to_lng' => 38.0,
            'distance_kilometers' => 5,
            'duration_minutes' => 10,
            'price_rub' => 1500,
            'offer_price_rub' => 3000,
            'offer_duration_minutes' => 15,
            'status' => 'offered',
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/orders/{$order->id}", [
                'status' => 'assigned',
            ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'assigned',
            'price_rub' => 3000,
            'duration_minutes' => 15,
        ]);
    }

    public function test_driver_cannot_take_order_with_incompatible_vehicle(): void
    {
        $driverRole = $this->createRole('driver');

        $driver = User::create([
            'surname' => 'Водитель',
            'name' => 'Денис',
            'phone' => '+79990000052',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $transportA = ModeTransport::create([ 'name' => 'Газель', 'characteristics' => [] ]);
        $transportB = ModeTransport::create([ 'name' => '5-тонник', 'characteristics' => [] ]);

        PriceList::create([
            'mode_transport_id' => $transportA->id,
            'category' => 'test_van_rate_c',
            'name' => 'Тест Газель 2',
            'price_per_km' => 50,
            'landing_price' => 500,
            'minimal_price' => 1000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        PriceList::create([
            'mode_transport_id' => $transportB->id,
            'category' => 'test_van_rate_d',
            'name' => 'Тест 5-тонник 2',
            'price_per_km' => 80,
            'landing_price' => 700,
            'minimal_price' => 2000,
            'billing_mode' => 'distance',
            'urban_coefficient' => 1.0,
            'suburban_coefficient' => 1.0,
            'peak_coefficient' => 1.0,
        ]);

        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'mode_transports_id' => $transportA->id,
            'mark' => 'GAZ',
            'model' => 'Gazelle',
            'vin_or_body_number' => 'VIN124',
            'status' => 'active',
        ]);

        $customer = User::create([
            'surname' => 'Клиент',
            'name' => 'Михаил',
            'phone' => '+79990000053',
            'password' => Hash::make('password'),
        ]);
        $customer->roles()->attach($this->createRole('customer')->id);

        $order = Order::create([
            'client_id' => $customer->id,
            'mode_transport_id' => $transportB->id,
            'cargo_name' => 'Груз C',
            'route_from' => 'E',
            'route_to' => 'F',
            'route_from_lat' => 55.6,
            'route_from_lng' => 37.6,
            'route_to_lat' => 56.6,
            'route_to_lng' => 38.6,
            'distance_kilometers' => 15,
            'duration_minutes' => 30,
            'status' => 'searching',
        ]);

        DriverState::create([
            'user_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'is_online' => true,
        ]);

        $token = $driver->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/driver/orders/{$order->id}", [
                'status' => 'offered',
                'vehicle_id' => $vehicle->id,
                'offer_price_rub' => 2500,
            ]);

        $response->assertStatus(422)
            ->assertJson(['status' => 'error']);
    }
}
