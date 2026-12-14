<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'description' => null,
            'captain_id' => User::factory(),
            'is_dissolved' => false,
        ];
    }

    /** Капитан команды автоматически становится участником (п. 6.3). */
    public function configure(): static
    {
        return $this->afterCreating(function (Team $team): void {
            TeamMembership::firstOrCreate([
                'user_id' => $team->captain_id,
                'team_id' => $team->id,
            ], [
                'joined_at' => now(),
                'left_at' => null,
                'leave_reason' => null,
            ]);
        });
    }

    /** Капитан передан явно (например, в тестах состава). */
    public function forCaptain(User $captain): static
    {
        return $this->set('captain_id', $captain->id);
    }

    public function dissolved(): static
    {
        return $this->set('is_dissolved', true);
    }
}
