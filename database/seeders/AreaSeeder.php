<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            [
                'slug' => 'parks',
                'name' => 'Уборка парков и скверов',
                'description' => 'Очищаем зелёные зоны города от мусора, листвы и сухих веток.',
                'placeholder_image' => 'assets/images/event-park.jpg',
                'sort_order' => 1,
            ],
            [
                'slug' => 'rivers',
                'name' => 'Очистка берегов водоёмов',
                'description' => 'Собираем пластик и бытовые отходы на берегах рек и озёр.',
                'placeholder_image' => 'assets/images/event-river.jpg',
                'sort_order' => 2,
            ],
            [
                'slug' => 'streets',
                'name' => 'Уборка городских улиц',
                'description' => 'Приводим в порядок дворы, улицы и общественные пространства.',
                'placeholder_image' => 'assets/images/event-street.jpg',
                'sort_order' => 3,
            ],
            [
                'slug' => 'greening',
                'name' => 'Озеленение территорий',
                'description' => 'Высаживаем деревья, кустарники и цветы, ухаживаем за посадками.',
                'placeholder_image' => 'assets/images/event-greening.jpg',
                'sort_order' => 4,
            ],
        ];

        foreach ($areas as $area) {
            Area::updateOrCreate(['slug' => $area['slug']], $area);
        }
    }
}
