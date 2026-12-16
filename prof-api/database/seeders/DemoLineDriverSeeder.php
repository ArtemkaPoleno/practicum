<?php

namespace Database\Seeders;

use App\Models\DriverLicense;
use App\Models\DriverState;
use App\Models\ModeTransport;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DemoLineDriverSeeder extends Seeder
{
    public function run(): void
    {
        $driverRole = Role::where('name', 'driver')->first();
        if (!$driverRole) {
            return;
        }

        $driver = User::updateOrCreate(
            ['phone' => '+79001111111'],
            [
                'surname' => 'Линия',
                'name' => 'Сергей',
                'patronymic' => 'Иванович',
                'password' => 'line1234',
                'active_role' => 'driver',
            ],
        );
        $driver->roles()->syncWithoutDetaching([$driverRole->id]);

        DriverLicense::updateOrCreate(
            ['user_id' => $driver->id],
            [
                'license_number' => '18 18 000001',
                'license_date' => '2020-05-12',
                'license_categories' => ['B', 'C', 'CE'],
                'has_loaders' => true,
                'loaders_count' => 2,
            ],
        );

        $vehicles = [
            'Газель' => ['ГАЗ', 'ГАЗель Next', 'XTA0000000000001'],
            '5-тонник' => ['КамАЗ', '4308', 'XTA0000000000002'],
            'Трал' => ['КамАЗ', '5490', 'XTA0000000000003'],
            'Экскаватор' => ['Hyundai', 'R180', 'XTA0000000000004'],
            'Манипулятор' => ['КамАЗ', 'КМУ', 'XTA0000000000005'],
            'Эвакуатор' => ['ГАЗ', 'ломаная платформа', 'XTA0000000000006'],
            'Трактор' => ['МТЗ', '82', 'XTA0000000000007'],
            'Пикап' => ['УАЗ', 'Пикап', 'XTA0000000000008'],
            'Самосвал' => ['КамАЗ', '65115', 'XTA0000000000009'],
        ];

        $firstVehicleId = null;
        foreach ($vehicles as $transportName => [$mark, $model, $vin]) {
            $transport = ModeTransport::where('name', $transportName)->first();
            if (!$transport) {
                continue;
            }

            $vehicle = Vehicle::updateOrCreate(
                ['vin_or_body_number' => $vin],
                [
                    'user_id' => $driver->id,
                    'mode_transports_id' => $transport->id,
                    'mark' => $mark,
                    'model' => $model,
                    'status' => 'available',
                ],
            );
            $firstVehicleId ??= $vehicle->id;
        }

        DriverState::updateOrCreate(
            ['user_id' => $driver->id],
            [
                'vehicle_id' => $firstVehicleId,
                'is_online' => true,
                'status' => 'available',
                'latitude' => 56.8528000,
                'longitude' => 53.2110000,
                'location_updated_at' => now(),
            ],
        );
    }
}
