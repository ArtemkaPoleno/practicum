<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ModeTransport;

class ModeTransportSeeder extends Seeder
{
    public function run(): void
    {
        $modes = [
            [
                'name' => 'Газель',
                'characteristics' => ['max_weight' => '1.5 тонны', 'volume' => '12 м³', 'length' => '3 метра']
            ],
            [
                'name' => '5-тонник',
                'characteristics' => ['max_weight' => '5 тонн', 'volume' => '30 м³', 'length' => '6 метров']
            ],
            [
                'name' => 'Эвакуатор',
                'characteristics' => ['max_weight' => '3.5 тонны', 'platform_type' => 'Ломаная', 'has_winch' => true]
            ],
            [
                'name' => 'Манипулятор',
                'characteristics' => ['body_capacity' => '10 тонн', 'crane_capacity' => '3 тонны', 'boom_length' => '8 метров']
            ],
            [
                'name' => 'Пикап',
                'characteristics' => ['max_weight' => '1 тонна', 'type' => 'Открытый бортовой']
            ],
            [
                'name' => 'Трактор',
                'characteristics' => ['type' => 'Колесный', 'power' => '80 л.с.', 'attachments' => 'Отвал, щетка']
            ],
            [
                'name' => 'Трал',
                'characteristics' => ['max_weight' => '20 тонн', 'volume' => '82 м³', 'length' => '13.6 метра']
            ],
            [
                'name' => 'Экскаватор',
                'characteristics' => ['bucket' => '0.5 м³', 'depth' => '5 метров']
            ],
            [
                'name' => 'Самосвал',
                'characteristics' => ['max_weight' => '10 тонн', 'body' => 'Самосвальный']
            ],
        ];

        foreach ($modes as $mode) {
            ModeTransport::updateOrCreate(
                ['name' => $mode['name']],
                ['characteristics' => $mode['characteristics']]
            );
        }
    }
}
