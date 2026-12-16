<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiReviewsTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_reviews_index_returns_success(): void
    {
        Review::create([
            'order_id' => Order::create([
                'client_id' => User::create([
                    'surname' => 'Клиент',
                    'name' => 'Александр',
                    'phone' => '+79990000070',
                    'password' => Hash::make('password'),
                ])->id,
                'cargo_name' => 'Товар',
                'weight_kg' => 10,
                'route_from' => 'A',
                'route_to' => 'B',
                'route_from_lat' => 55.0,
                'route_from_lng' => 37.0,
                'route_to_lat' => 56.0,
                'route_to_lng' => 38.0,
                'distance_kilometers' => 10,
                'duration_minutes' => 15,
                'status' => 'completed',
            ])->id,
            'author_id' => User::create([
                'surname' => 'Автор',
                'name' => 'Николай',
                'phone' => '+79990000071',
                'password' => Hash::make('password'),
            ])->id,
            'executor_id' => User::create([
                'surname' => 'Водитель',
                'name' => 'Сергей',
                'phone' => '+79990000072',
                'password' => Hash::make('password'),
            ])->id,
            'rating' => 5,
            'comment' => 'Отлично',
            'status' => 'published',
        ]);

        $response = $this->getJson('/api/reviews');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'links',
                'current_page',
                'total',
            ]);
    }

    public function test_authenticated_user_can_create_review(): void
    {
        $customerRole = $this->createRole('customer');
        $driverRole = $this->createRole('driver');

        $customer = User::create([
            'surname' => 'Клиент',
            'name' => 'Марина',
            'phone' => '+79990000073',
            'password' => Hash::make('password'),
        ]);
        $customer->roles()->attach($customerRole->id);

        $driver = User::create([
            'surname' => 'Водила',
            'name' => 'Дмитрий',
            'phone' => '+79990000074',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $order = Order::create([
            'client_id' => $customer->id,
            'cargo_name' => 'Мебель',
            'weight_kg' => 150,
            'route_from' => 'Москва',
            'route_to' => 'Колодец',
            'route_from_lat' => 55.7,
            'route_from_lng' => 37.6,
            'route_to_lat' => 55.8,
            'route_to_lng' => 37.7,
            'distance_kilometers' => 15,
            'duration_minutes' => 25,
            'status' => 'completed',
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/reviews', [
                'order_id' => $order->id,
                'executor_id' => $driver->id,
                'rating' => 5,
                'comment' => 'Отличная доставка',
            ]);

        $response->assertStatus(201)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'author_id' => $customer->id,
            'executor_id' => $driver->id,
            'rating' => 5,
        ]);
    }
}
