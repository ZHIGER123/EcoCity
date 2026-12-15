<?php

namespace Database\Factories;

use App\Enums\TeamJoinRequestStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamJoinRequest>
 */
class TeamJoinRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'team_id' => Team::factory(),
            'status' => TeamJoinRequestStatus::Pending->value,
            'decided_at' => null,
            'decision_comment' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->set('user_id', $user->id);
    }

    public function forTeam(Team $team): static
    {
        return $this->set('team_id', $team->id);
    }

    public function status(TeamJoinRequestStatus $status): static
    {
        return $this->set('status', $status->value)
            ->set('decided_at', $status === TeamJoinRequestStatus::Pending ? null : now());
    }
}
