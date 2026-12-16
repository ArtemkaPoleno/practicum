<?php

namespace Tests\Feature;

use App\Models\ModeTransport;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiDriverLineTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_driver_can_toggle_line_and_update_gps(): void
    {
        $driverRole = $this->createRole('driver');

        $driver = User::create([
            'surname' => 'Водитель',
            'name' => 'Иван',
            'phone' => '+79990000050',
            'password' => Hash::make('password'),
        ]);
        $driver->roles()->attach($driverRole->id);

        $mode = ModeTransport::create([
            'name' => 'Погрузчик',
            'characteristics' => ['type' => 'фронтальный'],
        ]);

        $vehicle = $driver->vehicles()->create([
            'mode_transports_id' => $mode->id,
            'mark' => 'Toyota',
            'model' => 'Loader',
            'vin_or_body_number' => 'VIN123ABCDEF',
            'photo_path' => null,
            'status' => 'available',
        ]);

        $token = $driver->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/driver/toggle-line', [
                'is_online' => true,
                'vehicle_id' => $vehicle->id,
            ]);

        $response->assertStatus(200)
            ->assertJson(['is_online' => true]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/driver/update-gps', [
                'latitude' => 55.7558,
                'longitude' => 37.6176,
            ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'Координаты обновлены']);
    }
}
