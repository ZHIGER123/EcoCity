<?php

namespace Database\Factories;

use App\Enums\MembershipLeaveReason;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TeamMembership>
 */
class TeamMembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'team_id' => Team::factory(),
            'joined_at' => now(),
            'left_at' => null,
            'leave_reason' => null,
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

    /** Завершённое членство с причиной. */
    public function left(MembershipLeaveReason $reason): static
    {
        return $this->set('left_at', now())->set('leave_reason', $reason);
    }
}
