<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Демонстрационные данные Приложения А. Нагрузочный LoadTestSeeder
     * не вызывается: запускается отдельно командой
     * php artisan db:seed --class=LoadTestSeeder
     */
    public function run(): void
    {
        $this->call([
            ActivityDirectionSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
