<?php

namespace Tests\Feature\Teams;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationParticipant;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Заявки на вступление (п. 6.4) и тесты 12.1 №12, №16. */
class TeamJoinRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_team_submits_request_and_captain_is_notified(): void
    {
        $team = Team::factory()->create();
        $applicant = User::factory()->create();

        $response = $this->actingAs($applicant)->post('/teams/'.$team->id.'/join-requests');

        $response->assertRedirect('/teams/'.$team->id)
            ->assertSessionHas('success');
        $this->assertTrue(TeamJoinRequest::query()
            ->where('user_id', $applicant->id)
            ->where('team_id', $team->id)
            ->where('status', TeamJoinRequestStatus::Pending->value)
            ->exists());
        $this->assertSame(1, $team->captain->notifications()->count());
    }

    public function test_second_pending_request_to_same_team_is_rejected(): void
    {
        $team = Team::factory()->create();
        $applicant = User::factory()->create();

        $this->actingAs($applicant)->post('/teams/'.$team->id.'/join-requests');
        $response = $this->actingAs($applicant)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/join-requests');

        $response->assertSessionHas('error');
        $this->assertSame(1, TeamJoinRequest::query()->where('user_id', $applicant->id)->count());
    }

    public function test_parallel_requests_to_several_teams_are_allowed(): void
    {
        $first = Team::factory()->create();
        $second = Team::factory()->create();
        $applicant = User::factory()->create();

        $this->actingAs($applicant)->post('/teams/'.$first->id.'/join-requests');
        $this->actingAs($applicant)->post('/teams/'.$second->id.'/join-requests');

        $this->assertSame(2, TeamJoinRequest::query()
            ->where('user_id', $applicant->id)
            ->where('status', TeamJoinRequestStatus::Pending->value)
            ->count());
    }

    public function test_rejected_request_blocks_reapply_until_cooldown_ends(): void
    {
        $team = Team::factory()->create();
        $applicant = User::factory()->create();

        TeamJoinRequest::factory()
            ->forUser($applicant)
            ->forTeam($team)
            ->status(TeamJoinRequestStatus::Rejected)
            ->create();

        $response = $this->actingAs($applicant)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/join-requests');

        $response->assertSessionHas('error');
        // В сообщении указано, когда можно подать снова (п. 6.4).
        $response->assertSessionHas('error', __('messages.reapply_after', [
            'team' => $team->name,
            'datetime' => now()->addHours((int) config('ecocity.reapply_cooldown_hours'))
                ->timezone(config('app.display_timezone'))->format('d.m.Y H:i'),
        ]));
    }

    public function test_reapply_allowed_after_cooldown(): void
    {
        $team = Team::factory()->create();
        $applicant = User::factory()->create();

        TeamJoinRequest::factory()
            ->forUser($applicant)
            ->forTeam($team)
            ->status(TeamJoinRequestStatus::Rejected)
            ->create(['decided_at' => now()->subHours((int) config('ecocity.reapply_cooldown_hours'))->subMinute()]);

        $response = $this->actingAs($applicant)->post('/teams/'.$team->id.'/join-requests');

        $response->assertSessionDoesntHaveErrors()->assertSessionHas('success');
        $this->assertSame(2, TeamJoinRequest::query()->where('user_id', $applicant->id)->count());
    }

    public function test_own_pending_request_can_be_withdrawn(): void
    {
        $team = Team::factory()->create();
        $applicant = User::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forUser($applicant)->forTeam($team)->create();

        $response = $this->actingAs($applicant)->post('/join-requests/'.$joinRequest->id.'/withdraw');

        $response->assertRedirect('/teams/'.$team->id);
        $this->assertSame(
            TeamJoinRequestStatus::Withdrawn->value,
            $joinRequest->fresh()->status->value,
        );
    }

    public function test_withdrawing_foreign_request_returns_404(): void
    {
        $team = Team::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forTeam($team)->create();
        $other = User::factory()->create();

        $this->actingAs($other)->post('/join-requests/'.$joinRequest->id.'/withdraw')
            ->assertNotFound();
    }

    public function test_request_to_full_team_is_rejected_on_submission(): void
    {
        $team = Team::factory()->create();
        $max = (int) config('ecocity.max_team_size');

        // Наполняем команду до лимита (капитан уже участник).
        for ($i = 1; $i < $max; $i++) {
            $member = User::factory()->create();
            TeamMembership::create([
                'user_id' => $member->id,
                'team_id' => $team->id,
                'joined_at' => now(),
            ]);
        }

        $applicant = User::factory()->create();

        $response = $this->actingAs($applicant)
            ->from('/teams/'.$team->id)
            ->post('/teams/'.$team->id.'/join-requests');

        $response->assertSessionHas('error', __('messages.team_full', [
            'team' => $team->name,
            'max' => $max,
        ]));
    }

    /** Тест 12.1 №16: вступление в команду аннулирует остальные заявки пользователя. */
    public function test_joining_a_team_annuls_other_pending_requests(): void
    {
        $target = Team::factory()->create();
        $otherTeam = Team::factory()->create();
        $applicant = User::factory()->create();

        $targetRequest = TeamJoinRequest::factory()->forUser($applicant)->forTeam($target)->create();
        $otherRequest = TeamJoinRequest::factory()->forUser($applicant)->forTeam($otherTeam)->create();

        $this->actingAs($target->captain)->post('/join-requests/'.$targetRequest->id.'/approve');

        $this->assertSame(
            TeamJoinRequestStatus::Approved->value,
            $targetRequest->fresh()->status->value,
        );
        $this->assertSame(
            TeamJoinRequestStatus::Annulled->value,
            $otherRequest->fresh()->status->value,
        );
        $this->assertTrue($applicant->activeMembership()->where('team_id', $target->id)->exists());
    }

    public function test_approval_rechecks_team_limit(): void
    {
        $team = Team::factory()->create();
        $max = (int) config('ecocity.max_team_size');

        for ($i = 1; $i < $max; $i++) {
            $member = User::factory()->create();
            TeamMembership::create([
                'user_id' => $member->id,
                'team_id' => $team->id,
                'joined_at' => now(),
            ]);
        }

        $applicant = User::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forUser($applicant)->forTeam($team)->create();

        $response = $this->actingAs($team->captain)
            ->from('/teams/'.$team->id)
            ->post('/join-requests/'.$joinRequest->id.'/approve');

        $response->assertSessionHas('error');
        $this->assertSame(
            TeamJoinRequestStatus::Pending->value,
            $joinRequest->fresh()->status->value,
        );
        $this->assertFalse($applicant->activeMembership()->exists());
    }

    /**
     * Тест 12.1 №12: одобрение заявки, превышающее лимит мероприятия,
     * блокируется, и ничего не изменяется (проверка отката транзакции).
     */
    public function test_approval_exceeding_event_limit_rolls_back_transaction(): void
    {
        $team = Team::factory()->create();
        $event = Event::factory()->withLimit(1)->create(['status' => EventStatus::RegistrationOpen->value]);

        // У команды подтверждённая регистрация; занято 1 место из 1 — мест нет.
        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Confirmed->value,
            'team_size' => 1,
        ]);
        foreach ($team->activeMemberships()->get() as $membership) {
            RegistrationParticipant::create([
                'registration_id' => $registration->id,
                'user_id' => $membership->user_id,
            ]);
        }

        $applicant = User::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forUser($applicant)->forTeam($team)->create();

        $response = $this->actingAs($team->captain)
            ->from('/teams/'.$team->id)
            ->post('/join-requests/'.$joinRequest->id.'/approve');

        $response->assertSessionHas('error');
        // Откат: заявка осталась на рассмотрении, членство не создано.
        $this->assertSame(
            TeamJoinRequestStatus::Pending->value,
            $joinRequest->fresh()->status->value,
        );
        $this->assertFalse($applicant->activeMembership()->exists());
        $this->assertSame(0, RegistrationParticipant::query()
            ->where('user_id', $applicant->id)
            ->count());
    }

    public function test_non_captain_cannot_approve_or_reject(): void
    {
        $team = Team::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forTeam($team)->create();
        $other = User::factory()->create();

        $this->actingAs($other)->post('/join-requests/'.$joinRequest->id.'/approve')->assertForbidden();
        $this->actingAs($other)->post('/join-requests/'.$joinRequest->id.'/reject')->assertForbidden();
        $this->assertSame(
            TeamJoinRequestStatus::Pending->value,
            $joinRequest->fresh()->status->value,
        );
    }
}
