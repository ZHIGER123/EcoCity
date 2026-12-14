<?php

namespace Tests\Feature\Teams;

use App\Enums\TeamJoinRequestStatus;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Приглашения (п. 6.6) и тесты 12.1 №15, №16. */
class TeamInviteTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'TESTINVITE0000000000000000000000000000001';

    public function test_captain_creates_invite_and_link_shown_once(): void
    {
        $team = Team::factory()->create();

        $response = $this->actingAs($team->captain)->post('/teams/'.$team->id.'/invites');

        $response->assertRedirect();
        $invite = TeamInvite::query()->where('team_id', $team->id)->firstOrFail();

        // В БД только SHA-256 (п. 6.6).
        $this->assertSame(64, strlen($invite->token_hash));
        $this->assertSame(1, preg_match('/^[0-9a-f]{64}$/', $invite->token_hash));
        $this->assertSame(0, $invite->used_count);
        $this->assertNotNull($invite->expires_at);

        // Токен ≥40 символов виден в сессии однократно.
        $token = session('invite_token');
        $this->assertIsString($token);
        $this->assertGreaterThanOrEqual(40, strlen($token));
        $this->assertSame(hash('sha256', $token), $invite->token_hash);

        // При повторном открытии страницы токен больше не показывается.
        $this->actingAs($team->captain)->get('/teams/'.$team->id.'/invites');
        $this->assertNull(session('invite_token'));
    }

    public function test_invalid_token_returns_404_with_same_message(): void
    {
        $this->get('/invite/'.self::TOKEN)
            ->assertNotFound()
            ->assertSee(__('messages.invalid_invite'), false);
    }

    /** Тест 12.1 №15: просроченное и исчерпанное приглашения не работают. */
    public function test_expired_and_exhausted_invites_return_404_with_same_message(): void
    {
        $expired = TeamInvite::factory()->forToken(self::TOKEN)->expired()->create();
        $expectedMessage = __('messages.invalid_invite');

        $this->get('/invite/'.self::TOKEN)
            ->assertNotFound()
            ->assertSee($expectedMessage, false);

        // Исчерпанное — с другим токеном, но то же сообщение.
        $exhausted = TeamInvite::factory()->forToken('EXHAUSTEDTOKEN0000000000000000000000000000')->exhausted()->create();

        $this->get('/invite/EXHAUSTEDTOKEN0000000000000000000000000000')
            ->assertNotFound()
            ->assertSee($expectedMessage, false);
    }

    public function test_revoked_invite_returns_404_with_same_message(): void
    {
        TeamInvite::factory()->forToken(self::TOKEN)->revoked()->create();

        $this->get('/invite/'.self::TOKEN)
            ->assertNotFound()
            ->assertSee(__('messages.invalid_invite'), false);
    }

    /** Тест 12.1 №15: после регистрации по приглашению пользователь возвращается на страницу приглашения. */
    public function test_registration_via_invite_returns_to_invite_page(): void
    {
        $invite = TeamInvite::factory()->forToken(self::TOKEN)->create();

        // Гость открывает страницу приглашения и уходит на регистрацию.
        $this->get('/invite/'.self::TOKEN)->assertOk();

        $this->get('/register?redirect='.urlencode('/invite/'.self::TOKEN))->assertOk();

        $response = $this->post('/register', [
            'name' => 'Волонтёр Двухсловный',
            'phone' => '+7 (701) 999-88-77',
            'email' => 'volunteer@example.com',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        // Возврат на страницу приглашения после регистрации (п. 6.6).
        $response->assertRedirect('/invite/'.self::TOKEN);

        $user = User::query()->where('email', 'volunteer@example.com')->firstOrFail();

        // Подтверждение вступления POST-запросом.
        $joinResponse = $this->actingAs($user)->post('/invite/'.self::TOKEN.'/join');
        $joinResponse->assertRedirect('/teams/'.$invite->team_id);
        $this->assertTrue($user->activeMembership()->where('team_id', $invite->team_id)->exists());
    }

    public function test_join_by_invite_increments_counter_and_fills_team(): void
    {
        $invite = TeamInvite::factory()->forToken(self::TOKEN)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/invite/'.self::TOKEN.'/join');

        $this->assertSame(1, $invite->fresh()->used_count);
        $this->assertTrue($user->activeMembership()->where('team_id', $invite->team_id)->exists());
    }

    /** Атомарность: исчерпанный счётчик не даёт вступить, лимит не превышается (п. 6.6). */
    public function test_exhausted_invite_cannot_be_used_beyond_limit(): void
    {
        $team = Team::factory()->create();
        $invite = TeamInvite::factory()->forTeam($team)->forToken(self::TOKEN)->create([
            'max_uses' => 1,
            'used_count' => 1,
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post('/invite/'.self::TOKEN.'/join')->assertNotFound();

        $this->assertSame(1, $invite->fresh()->used_count);
        $this->assertFalse($user->activeMembership()->exists());
    }

    public function test_join_by_invite_annuls_other_pending_requests(): void
    {
        $invite = TeamInvite::factory()->forToken(self::TOKEN)->create();
        $user = User::factory()->create();
        $otherRequest = TeamJoinRequest::factory()->forUser($user)->create();

        $this->actingAs($user)->post('/invite/'.self::TOKEN.'/join');

        $this->assertSame(
            TeamJoinRequestStatus::Annulled->value,
            $otherRequest->fresh()->status->value,
        );
    }

    public function test_user_in_another_team_cannot_join_by_invite(): void
    {
        $currentTeam = Team::factory()->create();
        $user = $currentTeam->captain;
        $invite = TeamInvite::factory()->forToken(self::TOKEN)->create();

        $this->actingAs($user)->post('/invite/'.self::TOKEN.'/join')->assertNotFound();

        $this->assertSame(0, $invite->fresh()->used_count);
    }

    public function test_captain_can_revoke_invite(): void
    {
        $invite = TeamInvite::factory()->create();

        $this->actingAs($invite->team->captain)->post('/invites/'.$invite->id.'/revoke');

        $this->assertNotNull($invite->fresh()->revoked_at);
    }

    public function test_non_captain_cannot_create_or_revoke_invites(): void
    {
        $team = Team::factory()->create();
        $other = User::factory()->create();
        $invite = TeamInvite::factory()->forTeam($team)->create();

        $this->actingAs($other)->post('/teams/'.$team->id.'/invites')->assertForbidden();
        $this->actingAs($other)->get('/teams/'.$team->id.'/invites')->assertForbidden();
        $this->actingAs($other)->post('/invites/'.$invite->id.'/revoke')->assertForbidden();

        // Приглашение не создано вторым пользователем и не отозвано.
        $this->assertSame(1, $team->invites()->count());
        $this->assertNull($invite->fresh()->revoked_at);
    }
}
