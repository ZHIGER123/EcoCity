<?php

namespace Tests\Feature\Teams;

use App\Enums\EventStatus;
use App\Enums\MembershipLeaveReason;
use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\TeamJoinRequest;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Членство: выход, исключение, передача капитанства (п. 6.5), тест 12.1 №14. */
class TeamMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_leaves_team(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $response = $this->actingAs($member)->post('/teams/'.$team->id.'/leave');

        $response->assertRedirect('/teams');
        $membership = TeamMembership::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertNotNull($membership->left_at);
        $this->assertSame(MembershipLeaveReason::Voluntary, $membership->leave_reason);
        $this->assertFalse($team->fresh()->is_dissolved);
    }

    /** Тест 12.1 №14 (первая часть): капитан не может покинуть команду с другими участниками. */
    public function test_captain_cannot_leave_while_other_members_exist(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $response = $this->actingAs($team->captain)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/leave');

        $response->assertSessionHas('error', __('messages.captain_cannot_leave'));
        $this->assertNull($team->captain->memberships()->active()->first()->left_at);
        $this->assertFalse($team->fresh()->is_dissolved);
    }

    /** Тест 12.1 №14 (вторая часть): единственный участник при выходе расформировывает команду. */
    public function test_sole_member_leaving_dissolves_team(): void
    {
        $team = Team::factory()->create();

        $response = $this->actingAs($team->captain)->post('/teams/'.$team->id.'/leave');

        $response->assertRedirect('/teams')->assertSessionHas('success');
        $this->assertTrue($team->fresh()->is_dissolved);
        $membership = TeamMembership::query()->where('user_id', $team->captain_id)->firstOrFail();
        $this->assertSame(MembershipLeaveReason::TeamDissolved, $membership->leave_reason);
    }

    public function test_captain_removes_member(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $response = $this->actingAs($team->captain)->post('/teams/'.$team->id.'/members/'.$member->id.'/remove');

        $response->assertRedirect('/teams/'.$team->id);
        $membership = TeamMembership::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertSame(MembershipLeaveReason::RemovedByCaptain, $membership->leave_reason);
    }

    public function test_captain_cannot_remove_self(): void
    {
        $team = Team::factory()->create();

        $response = $this->actingAs($team->captain)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/members/'.$team->captain_id.'/remove');

        $response->assertSessionHas('error', __('messages.captain_cannot_leave'));
    }

    public function test_non_captain_cannot_remove_members(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();
        $other = User::factory()->create();

        $this->actingAs($other)->post('/teams/'.$team->id.'/members/'.$member->id.'/remove')
            ->assertForbidden();
    }

    public function test_captaincy_transfer_requires_correct_password(): void
    {
        $captain = User::factory()->create(['password' => 'captainpass1']);
        $team = Team::factory()->forCaptain($captain)->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $response = $this->actingAs($captain)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/transfer-captaincy', [
                'user_id' => $member->id,
                'password' => 'wrong-password',
            ]);

        $response->assertSessionHas('error');
        $this->assertSame($captain->id, $team->fresh()->captain_id);
    }

    public function test_captaincy_transfer_to_member(): void
    {
        $captain = User::factory()->create(['password' => 'captainpass1']);
        $team = Team::factory()->forCaptain($captain)->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $response = $this->actingAs($captain)
            ->post('/teams/'.$team->id.'/transfer-captaincy', [
                'user_id' => $member->id,
                'password' => 'captainpass1',
            ]);

        $response->assertRedirect('/teams/'.$team->id);
        $this->assertSame($member->id, $team->fresh()->captain_id);
    }

    public function test_captaincy_transfer_to_non_member_fails(): void
    {
        $captain = User::factory()->create(['password' => 'captainpass1']);
        $team = Team::factory()->forCaptain($captain)->create();
        $outsider = User::factory()->create();

        $response = $this->actingAs($captain)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/transfer-captaincy', [
                'user_id' => $outsider->id,
                'password' => 'captainpass1',
            ]);

        $response->assertSessionHas('error');
        $this->assertSame($captain->id, $team->fresh()->captain_id);
    }

    /**
     * Тест 12.1 №13: выход участника из команды, зарегистрированной
     * на мероприятие с закрытой регистрацией, блокируется (п. 8.4).
     */
    public function test_leaving_team_with_closed_registration_is_blocked(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $event = Event::factory()->create(['status' => EventStatus::RegistrationClosed->value]);
        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Confirmed->value,
            'team_size' => 2,
        ]);

        $response = $this->actingAs($member)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/leave');

        $response->assertSessionHas('error');
        // Откат: членство сохранено.
        $this->assertNull(TeamMembership::query()->where('user_id', $member->id)->firstOrFail()->left_at);
        $this->assertSame(
            RegistrationStatus::Confirmed->value,
            $registration->fresh()->status->value,
        );
    }

    public function test_leaving_team_with_open_registration_updates_registration_size(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $event = Event::factory()->create(['status' => EventStatus::RegistrationOpen->value]);
        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Waitlist->value,
            'team_size' => 2,
        ]);

        $this->actingAs($member)->post('/teams/'.$team->id.'/leave');

        // Лист ожидания: учитываемый размер команды обновлён (п. 8.4 п. 6).
        $this->assertSame(1, $registration->fresh()->team_size);
    }

    public function test_user_leaving_annuls_nothing_but_history_kept(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $this->actingAs($member)->post('/teams/'.$team->id.'/leave');

        // История членства не удаляется (п. 6.5).
        $this->assertSame(1, TeamMembership::query()->where('user_id', $member->id)->count());
    }
}
