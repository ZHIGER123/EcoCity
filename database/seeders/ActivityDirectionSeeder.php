<?php

namespace Database\Seeders;

use App\Models\ActivityDirection;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Справочник направлений деятельности (п. 7.1) — ровно четыре записи
 * задания. Заглушки по направлениям — иллюстрации клиента (п. 7.2).
 */
class ActivityDirectionSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $directions = [
            ['name' => 'Уборка парков и скверов', 'placeholder_path' => 'images/directions/park.jpg'],
            ['name' => 'Очистка берегов водоёмов', 'placeholder_path' => 'images/directions/river.jpg'],
            ['name' => 'Уборка городских улиц', 'placeholder_path' => 'images/directions/street.jpg'],
            ['name' => 'Озеленение территорий', 'placeholder_path' => 'images/directions/greening.jpg'],
        ];

        foreach ($directions as $direction) {
            ActivityDirection::firstOrCreate(
                ['name' => $direction['name']],
                ['placeholder_path' => $direction['placeholder_path']],
            );
        }
    }
}
