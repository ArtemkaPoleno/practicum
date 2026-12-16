<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PriceList;
use App\Models\ModeTransport;

class PriceListSeeder extends Seeder
{
    public function run(): void
    {
        $prices = [
            [
                'transport_name' => null,
                'category' => 'loaders',
                'name' => 'Грузчики (за час/чел)',
                'billing_mode' => 'time',
                'price_per_km' => null,
                'price_per_minute' => 0.92,
                'min_time_minutes' => 180,
                'landing_price' => null,
                'minimal_price' => 165.00,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.3,
            ],
            [
                'transport_name' => 'Газель',
                'category' => 'van_1.5t',
                'name' => 'Газель (до 1.5т)',
                'billing_mode' => 'distance',
                'price_per_km' => 55,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 500,
                'minimal_price' => 1300,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => '5-тонник',
                'category' => 'van_5t',
                'name' => '5-тонник',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 700,
                'minimal_price' => 4200,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Эвакуатор',
                'category' => 'evacuator',
                'name' => 'Эвакуатор',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 1000,
                'minimal_price' => 1000,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Манипулятор',
                'category' => 'manipulator',
                'name' => 'Манипулятор/Автовышка',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 1500,
                'minimal_price' => 4800,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Пикап',
                'category' => 'pickup',
                'name' => 'Пикап',
                'billing_mode' => 'distance',
                'price_per_km' => 42,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 400,
                'minimal_price' => 1000,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Трал',
                'category' => 'trailer',
                'name' => 'Трал',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 2000,
                'minimal_price' => 8500,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Экскаватор',
                'category' => 'excavator',
                'name' => 'Экскаватор',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 1500,
                'minimal_price' => 5500,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Самосвал',
                'category' => 'dump',
                'name' => 'Самосвал',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 1000,
                'minimal_price' => 4500,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
            [
                'transport_name' => 'Трактор',
                'category' => 'tractor',
                'name' => 'Трактор',
                'billing_mode' => 'fixed',
                'price_per_km' => null,
                'price_per_minute' => null,
                'min_time_minutes' => null,
                'landing_price' => 1500,
                'minimal_price' => 5000,
                'urban_coefficient' => 1.0,
                'suburban_coefficient' => 1.2,
                'peak_coefficient' => 1.1,
            ],
        ];

        foreach ($prices as $price) {
            $transportId = null;

            // Если имя транспорта указано, ищем его ID в таблице mode_transports
            if (!empty($price['transport_name'])) {
                $transportId = ModeTransport::where('name', $price['transport_name'])->value('id');
            }

            PriceList::updateOrCreate(
                ['category' => $price['category']],
                [
                    'mode_transport_id' => $transportId,
                    'name' => $price['name'],
                    'price_per_km' => $price['price_per_km'],
                    'price_per_minute' => $price['price_per_minute'],
                    'min_time_minutes' => $price['min_time_minutes'],
                    'landing_price' => $price['landing_price'],
                    'minimal_price' => $price['minimal_price'],
                    'billing_mode' => $price['billing_mode'],
                    'urban_coefficient' => $price['urban_coefficient'],
                    'suburban_coefficient' => $price['suburban_coefficient'],
                    'peak_coefficient' => $price['peak_coefficient'],
                ]
            );
        }
    }
}
