<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        $directions = [
            [
                'slug' => 'parks',
                'name' => 'Уборка парков и скверов',
                'description' => 'Очищаем зелёные зоны города от мусора, листвы и сухих веток, поддерживаем чистоту парков и скверов для отдыха жителей.',
                'placeholder_image' => 'images/event-park.jpg',
                'sort_order' => 1,
            ],
            [
                'slug' => 'water',
                'name' => 'Очистка берегов водоёмов',
                'description' => 'Собираем пластик и бытовые отходы на берегах рек и озёр, предотвращая загрязнение водных экосистем.',
                'placeholder_image' => 'images/event-river.jpg',
                'sort_order' => 2,
            ],
            [
                'slug' => 'streets',
                'name' => 'Уборка городских улиц',
                'description' => 'Приводим в порядок дворы, улицы, тротуары и общественные пространства, популяризируем раздельный сбор отходов.',
                'placeholder_image' => 'images/event-street.jpg',
                'sort_order' => 3,
            ],
            [
                'slug' => 'greening',
                'name' => 'Озеленение территорий',
                'description' => 'Высаживаем молодые деревья, кустарники и цветы, ухаживаем за городскими насаждениями и создаём новые зелёные уголки.',
                'placeholder_image' => 'images/event-greening.jpg',
                'sort_order' => 4,
            ],
        ];

        foreach ($directions as $data) {
            Direction::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }
    }
}
