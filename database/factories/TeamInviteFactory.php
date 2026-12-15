<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamInvite>
 */
class TeamInviteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            // Хеш тестового токена; для явного контроля используйте forToken().
            'token_hash' => hash('sha256', 'token-'.fake()->unique()->uuid()),
            'created_by' => User::factory(),
            'expires_at' => now()->addHours((int) config('ecocity.invite_ttl_hours', 72)),
            'max_uses' => (int) config('ecocity.invite_max_uses', 5),
            'used_count' => 0,
            'revoked_at' => null,
        ];
    }

    public function forTeam(Team $team): static
    {
        return $this->set('team_id', $team->id);
    }

    /** Приглашение с известным тестовым токеном (в БД — хеш). */
    public function forToken(string $token): static
    {
        return $this->set('token_hash', hash('sha256', $token));
    }

    public function expired(): static
    {
        return $this->set('expires_at', now()->subMinute());
    }

    public function exhausted(): static
    {
        return $this->set('used_count', 5)->set('max_uses', 5);
    }

    public function revoked(): static
    {
        return $this->set('revoked_at', now());
    }
}
