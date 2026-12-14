<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\ActivityDirection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = now()->addDays(7);

        return [
            'activity_direction_id' => ActivityDirection::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(3),
            'address' => fake()->address(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(5),
            'max_participants' => 100,
            'status' => EventStatus::RegistrationOpen->value,
            'cancel_reason' => null,
        ];
    }

    public function status(EventStatus $status): static
    {
        return $this->set('status', $status->value);
    }

    public function withLimit(int $limit): static
    {
        return $this->set('max_participants', $limit);
    }
}
