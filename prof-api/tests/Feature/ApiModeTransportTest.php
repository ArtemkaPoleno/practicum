<?php

namespace Tests\Feature;

use App\Models\ModeTransport;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiModeTransportTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_mode_transports_index_and_show(): void
    {
        $mode = ModeTransport::create([
            'name' => 'Экскаватор',
            'characteristics' => ['capacity' => '10 тонн'],
        ]);

        $response = $this->getJson('/api/mode-transports');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->assertJsonFragment(['name' => 'Экскаватор']);

        $response = $this->getJson("/api/mode-transports/{$mode->id}");

        $response->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->assertJsonPath('data.name', 'Экскаватор');
    }

    public function test_admin_can_create_update_and_delete_mode_transport(): void
    {
        $adminRole = $this->createRole('admin');

        $user = User::create([
            'surname' => 'Админ',
            'name' => 'Администратор',
            'phone' => '+79990000020',
            'password' => Hash::make('password'),
        ]);
        $user->roles()->attach($adminRole->id);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/mode-transports', [
            'name' => 'Кран',
            'characteristics' => ['height' => '20 м'],
            'price_list' => [
                'category' => 'crane',
                'name' => 'Стандартный тариф',
                'price_per_km' => 100,
                'landing_price' => 500,
                'minimal_price' => 1500,
                'billing_mode' => 'distance',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJson(['status' => 'success']);

        $modeId = $response->json('data.id');

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/mode-transports/{$modeId}", [
            'name' => 'Кран 24',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Вид техники и прайс-лист обновлены']);

        $response = $this->actingAs($user, 'sanctum')->deleteJson("/api/mode-transports/{$modeId}");

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseMissing('mode_transports', ['id' => $modeId]);
    }
}
