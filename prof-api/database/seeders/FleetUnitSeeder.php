<?php

namespace Database\Seeders;

use App\Models\FleetUnit;
use App\Services\FleetTrack;
use Illuminate\Database\Seeder;

class FleetUnitSeeder extends Seeder
{
    public function run(): void
    {
        $kinds = [
            ['kind' => 'gazelle', 'kind_label' => 'Газель', 'image' => '/images/van.png', 'models' => ['ГАЗель Next', 'ГАЗель NN'], 'specs' => ['1,5 т', '12 м³', 'длина 3 м'], 'price_label' => '55 ₽/км', 'landing_label' => 'от 1 300 ₽'],
            ['kind' => 'kamaz', 'kind_label' => 'КамАЗ', 'image' => '/images/wagon.png', 'models' => ['КамАЗ 4308', 'КамАЗ 65117'], 'specs' => ['5 т', '30 м³', 'длина 6 м'], 'price_label' => 'от 4 200 ₽', 'landing_label' => 'подача 700 ₽'],
            ['kind' => 'trailer', 'kind_label' => 'Фура', 'image' => '/images/truck.png', 'models' => ['КамАЗ 5490', 'Тягач с п/п'], 'specs' => ['20 т', 'тент 82 м³', '13,6 м'], 'price_label' => 'от 8 500 ₽', 'landing_label' => 'подача 2 000 ₽'],
            ['kind' => 'excavator', 'kind_label' => 'Экскаватор', 'image' => '/images/fleet/excavator.svg', 'models' => ['Экскаватор гусеничный', 'Экскаватор колёсный'], 'specs' => ['ковш 0,5 м³', 'глубина 5 м'], 'price_label' => 'от 5 500 ₽', 'landing_label' => 'подача 1 500 ₽'],
            ['kind' => 'manipulator', 'kind_label' => 'Манипулятор', 'image' => '/images/fleet/manipulator.svg', 'models' => ['КамАЗ с КМУ', 'Автовышка'], 'specs' => ['стрела 8 м', 'кузов 10 т', 'кран 3 т'], 'price_label' => 'от 4 800 ₽', 'landing_label' => 'подача 1 500 ₽'],
            ['kind' => 'evacuator', 'kind_label' => 'Эвакуатор', 'image' => '/images/fleet/evacuator.svg', 'models' => ['Эвакуатор ломаный', 'Эвакуатор с лебёдкой'], 'specs' => ['до 3,5 т', 'ломаная платформа'], 'price_label' => 'от 1 000 ₽', 'landing_label' => 'подача 1 000 ₽'],
            ['kind' => 'tractor', 'kind_label' => 'Трактор', 'image' => '/images/fleet/tractor.svg', 'models' => ['МТЗ-82', 'Трактор колёсный'], 'specs' => ['80 л.с.', 'отвал и щётка'], 'price_label' => 'от 5 000 ₽', 'landing_label' => 'подача 1 500 ₽'],
            ['kind' => 'pickup', 'kind_label' => 'Пикап', 'image' => '/images/fleet/pickup.svg', 'models' => ['УАЗ Пикап', 'Пикап бортовой'], 'specs' => ['1 т', 'открытый борт'], 'price_label' => '42 ₽/км', 'landing_label' => 'от 1 000 ₽'],
        ];
        $routes = ['center', 'north', 'east', 'south', 'west', 'river'];
        $letters = preg_split('//u', 'АВЕКМНОРСТУХ', -1, PREG_SPLIT_NO_EMPTY);

        for ($index = 0; $index < 36; $index++) {
            $template = $kinds[$index % count($kinds)];
            $routeKey = $routes[$index % count($routes)];
            $busy = $index % 3 === 0;
            $letter = fn (int $shift) => $letters[($index * 3 + $shift) % count($letters)];
            $number = str_pad((string) (100 + (($index * 73) % 900)), 3, '0', STR_PAD_LEFT);
            $plate = $letter(0).$number.$letter(2).$letter(5).' 18';
            $offset = fmod($index * 0.137, 1) * FleetTrack::length($routeKey);
            $place = FleetTrack::point($routeKey, $offset);
            $speed = (int) round((10 + ($index % 6) * 1.2) * 3.6);

            FleetUnit::updateOrCreate(
                ['plate' => $plate],
                [
                    'model' => $template['models'][$index % count($template['models'])],
                    'kind' => $template['kind'],
                    'kind_label' => $template['kind_label'],
                    'image' => $template['image'],
                    'specs' => $template['specs'],
                    'price_label' => $template['price_label'],
                    'landing_label' => $template['landing_label'],
                    'status' => $busy ? 'busy' : 'free',
                    'route_key' => $routeKey,
                    'offset_meters' => $offset,
                    'cruise_speed_kmh' => $speed,
                    'motion_started_at' => $busy ? now() : null,
                    'latitude' => $place['lat'],
                    'longitude' => $place['lon'],
                    'bearing' => $place['bearing'],
                ],
            );
        }
    }
}
