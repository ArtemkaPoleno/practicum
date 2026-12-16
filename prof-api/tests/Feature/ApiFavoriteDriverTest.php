<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiFavoriteDriverTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_customer_can_toggle_driver_favorite(): void
    {
        $customerRole = $this->createRole('customer');
        $driverRole = $this->createRole('driver');

        $customer = User::create([
            'surname' => 'Клиент',
            'name' => 'Мария',
            'phone' => '+79990000060',
            'password' => Hash::make('password'),
        ]);
        $customer->roles()->attach($customerRole->id);

        $driver = User::create([
            'surname' => 'Водитель',
            'name' => 'Алексей',
            'phone' => '+79990000061',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/drivers/{$driver->id}/toggle", []);

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'status' => 'added']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/drivers');

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $driver->id]);
    }
}
