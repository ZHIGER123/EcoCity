<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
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
            // Оптимистическая блокировка: версия записи (п. 7.6).
            'version' => 1,
        ];
    }

    public function status(EventStatus $status): static
    {
        return $this->set('status', $status->value);
    }

    /** «Отменено» — причина обязательна и на уровне CHECK БД (п. 7.1). */
    public function cancelled(string $reason = 'Плохие погодные условия в районе проведения'): static
    {
        return $this->state([
            'status' => EventStatus::Cancelled->value,
            'cancel_reason' => $reason,
        ]);
    }

    /**
     * Согласованное окно проведения: все зависимые поля двигаются
     * вместе с началом, чтобы не нарушать CHECK-ограничения БД
     * (ends_at > starts_at, длительность ≤ 12 ч, окно регистрации до начала).
     */
    public function heldAt(CarbonInterface $startsAt, int $durationHours = 3): static
    {
        return $this->state([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours($durationHours),
            'registration_starts_at' => $startsAt->copy()->subDays(2),
            'registration_ends_at' => $startsAt->copy()->subDay(),
        ]);
    }

    public function withLimit(int $limit): static
    {
        return $this->set('max_participants', $limit);
    }
}
