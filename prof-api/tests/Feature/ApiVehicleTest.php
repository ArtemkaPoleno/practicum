<?php

namespace Tests\Feature;

use App\Models\ModeTransport;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiVehicleTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_driver_can_manage_vehicles(): void
    {
        $driverRole = $this->createRole('driver');

        $user = User::create([
            'surname' => 'Водитель',
            'name' => 'Иван',
            'phone' => '+79990000030',
            'password' => Hash::make('password'),
        ]);
        $user->roles()->attach($driverRole->id);

        $mode = ModeTransport::create([
            'name' => 'Бульдозер',
            'characteristics' => ['power' => '200 л.с.'],
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/vehicles', [
                'mode_transports_id' => $mode->id,
                'mark' => 'Caterpillar',
                'model' => 'D7',
                'vin_or_body_number' => 'VIN1234567890',
            ]);

        $response->assertStatus(201)
            ->assertJson(['status' => 'success']);

        $vehicleId = $response->json('vehicle.id');

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/vehicles');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/vehicles/{$vehicleId}");

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/vehicles/{$vehicleId}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicleId]);
    }
}
