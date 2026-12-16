<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiUserTest extends TestCase
{
    private function createRole(string $name): Role
    {
        $role = new Role();
        $role->name = $name;
        $role->save();

        return $role;
    }

    public function test_user_registration_returns_token(): void
    {
        $this->createRole('customer');

        $response = $this->postJson('/api/user/register', [
            'surname' => 'Иванов',
            'name' => 'Иван',
            'phone' => '+79990000010',
            'password' => 'secret123',
            'has_loaders' => false,
            'loaders_count' => 0,
            'roles' => ['customer'],
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['status', 'message', 'access_token', 'token_type', 'user']);

        $this->assertDatabaseHas('users', [
            'phone' => '+79990000010',
            'surname' => 'Иванов',
        ]);
    }

    public function test_login_returns_token_for_existing_user(): void
    {
        User::create([
            'surname' => 'Сидоров',
            'name' => 'Сидор',
            'phone' => '+79990000011',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/user/login', [
            'phone' => '+79990000011',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['status', 'message', 'access_token', 'token_type', 'user']);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::create([
            'surname' => 'Петров',
            'name' => 'Пётр',
            'phone' => '+79990000012',
            'password' => Hash::make('password'),
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/user/logout');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);
    }

    public function test_authenticated_user_can_update_profile(): void
    {
        $user = User::create([
            'surname' => 'Семенов',
            'name' => 'Семен',
            'phone' => '+79990000013',
            'password' => Hash::make('password'),
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/user', [
                'name' => 'СеменНов',
            ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('users', [
            'phone' => '+79990000013',
            'name' => 'СеменНов',
        ]);
    }

    public function test_driver_license_is_updated_for_driver_user(): void
    {
        $driverRole = $this->createRole('driver');

        $user = User::create([
            'surname' => 'Водянов',
            'name' => 'Водя',
            'phone' => '+79990000015',
            'password' => Hash::make('password'),
        ]);

        $user->roles()->attach($driverRole->id);
        $user->driverLicense()->create([
            'license_number' => '12 34 567890',
            'license_date' => '2020-01-01',
            'license_categories' => ['B'],
            'has_loaders' => false,
            'loaders_count' => 0,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/user', [
                'license_number' => '98 76 543210',
                'has_loaders' => true,
                'loaders_count' => 2,
            ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('driver_license', [
            'user_id' => $user->id,
            'license_number' => '98 76 543210',
            'has_loaders' => true,
            'loaders_count' => 2,
        ]);
    }

    public function test_authenticated_user_can_delete_account(): void
    {
        $user = User::create([
            'surname' => 'Алексеев',
            'name' => 'Алексей',
            'phone' => '+79990000014',
            'password' => Hash::make('password'),
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/user', [
                'password' => 'password',
            ]);

        $response->assertStatus(204);

        $this->assertDatabaseMissing('users', [
            'phone' => '+79990000014',
        ]);
    }
}
