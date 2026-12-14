<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ActivityDirection>
 */
class ActivityDirectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->sentence(2),
        ];
    }
}
