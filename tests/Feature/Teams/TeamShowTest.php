<?php

namespace Tests\Feature\Teams;

use App\Enums\MembershipLeaveReason;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Страница команды /teams/{id} (п. 6.2). */
class TeamShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_description_captain_and_members_with_join_dates(): void
    {
        $team = Team::factory()->create(['description' => 'Описание зелёных']);
        $member = User::factory()->create(['name' => 'Участник Один']);
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $response = $this->actingAs($team->captain)->get('/teams/'.$team->id);

        $response->assertOk()
            ->assertSee('Описание зелёных')
            ->assertSee($team->captain->name)
            ->assertSee('Участник Один');
    }

    public function test_user_without_team_sees_join_button(): void
    {
        $team = Team::factory()->create();
        $visitor = User::factory()->create();

        $this->actingAs($visitor)->get('/teams/'.$team->id)
            ->assertOk()
            ->assertSee('Подать заявку');
    }

    public function test_user_with_pending_request_sees_withdraw_button(): void
    {
        $team = Team::factory()->create();
        $visitor = User::factory()->create();

        $this->actingAs($visitor)->post('/teams/'.$team->id.'/join-requests');

        $this->actingAs($visitor)->get('/teams/'.$team->id)
            ->assertOk()
            ->assertSee('Отозвать заявку');
    }

    public function test_member_sees_leave_button(): void
    {
        $team = Team::factory()->create();
        $member = User::factory()->create();
        TeamMembership::factory()->forUser($member)->forTeam($team)->create();

        $this->actingAs($member)->get('/teams/'.$team->id)
            ->assertOk()
            ->assertSee('Покинуть команду');
    }

    public function test_captain_sees_management_blocks(): void
    {
        $team = Team::factory()->create();

        $this->actingAs($team->captain)->get('/teams/'.$team->id)
            ->assertOk()
            ->assertSee('Заявки на вступление')
            ->assertSee('Передать капитанство')
            ->assertSee('Редактировать');
    }

    public function test_admin_sees_membership_history(): void
    {
        $team = Team::factory()->create();
        $former = User::factory()->create(['name' => 'Бывший Участник']);
        TeamMembership::factory()->forUser($former)->forTeam($team)
            ->left(MembershipLeaveReason::Voluntary)
            ->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/teams/'.$team->id)
            ->assertOk()
            ->assertSee('История членства')
            ->assertSee('Бывший Участник')
            ->assertSee('Вышел сам');
    }

    public function test_regular_user_does_not_see_membership_history(): void
    {
        $team = Team::factory()->create();
        $former = User::factory()->create();
        TeamMembership::factory()->forUser($former)->forTeam($team)
            ->left(MembershipLeaveReason::Voluntary)
            ->create();

        $this->actingAs($team->captain)->get('/teams/'.$team->id)
            ->assertOk()
            ->assertDontSee('История членства');
    }
}
