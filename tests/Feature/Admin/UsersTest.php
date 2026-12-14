<?php

namespace Tests\Feature\Admin;

use App\Enums\MembershipLeaveReason;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Таблица пользователей, экспорт CSV и блокировка (п. 5.5). */
class UsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function makeTeamWithMembers(int $members, ?User $captain = null): Team
    {
        $captain ??= User::factory()->create(['name' => 'Капитан Команды']);
        $team = Team::create(['name' => 'Тестовая команда', 'captain_id' => $captain->id]);

        TeamMembership::create([
            'user_id' => $captain->id,
            'team_id' => $team->id,
            'joined_at' => now(),
        ]);

        for ($i = 0; $i < $members - 1; $i++) {
            $member = User::factory()->create();
            TeamMembership::create([
                'user_id' => $member->id,
                'team_id' => $team->id,
                'joined_at' => now(),
            ]);
        }

        return $team;
    }

    public function test_volunteer_gets_403_on_users_and_block_actions(): void
    {
        $volunteer = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($volunteer)->get('/users')->assertForbidden();
        $this->actingAs($volunteer)->get('/users/export.csv')->assertForbidden();
        $this->actingAs($volunteer)->post("/users/{$target->id}/block")->assertForbidden();
        $this->actingAs($volunteer)->post("/users/{$target->id}/unblock")->assertForbidden();
    }

    public function test_search_finds_user_by_phone_in_any_format(): void
    {
        $user = User::factory()->create(['phone' => '+77011234567', 'name' => 'Алима Сериккызы']);
        User::factory()->create(['name' => 'Другой Человек']);

        foreach (['+7 (701) 123-45-67', '87011234567', '7 701 123 45 67', '7011234567'] as $format) {
            $response = $this->actingAs($this->admin)->get('/users?search='.urlencode($format));

            $rows = $response->viewData('users')->getCollection();
            $this->assertSame(1, $rows->count(), "формат {$format}");
            $this->assertTrue($rows->contains($user), "формат {$format}");
        }
    }

    public function test_search_and_filters_work(): void
    {
        $captain = User::factory()->create(['name' => 'Капитан Очевидность']);
        $team = Team::create(['name' => 'Команда поиска', 'captain_id' => $captain->id]);
        TeamMembership::create(['user_id' => $captain->id, 'team_id' => $team->id, 'joined_at' => now()]);

        $lonely = User::factory()->create(['name' => 'Один Одинокий']);

        // Фильтр «в команде».
        $inTeam = $this->actingAs($this->admin)->get('/users?team=in')->viewData('users')->getCollection();
        $this->assertTrue($inTeam->contains($captain));
        $this->assertFalse($inTeam->contains($lonely));

        // Фильтр «без команды».
        $without = $this->actingAs($this->admin)->get('/users?team=out')->viewData('users')->getCollection();
        $this->assertTrue($without->contains($lonely));
        $this->assertFalse($without->contains($captain));

        // Поиск по подстроке имени.
        $byName = $this->actingAs($this->admin)->get('/users?search='.urlencode('Одинокий'))->viewData('users')->getCollection();
        $this->assertTrue($byName->contains($lonely));
        $this->assertFalse($byName->contains($captain));
    }

    public function test_export_csv_has_bom_semicolon_and_russian_headers(): void
    {
        $user = User::factory()->create(['name' => 'Алима Сериккызы', 'phone' => '+77011234567']);

        $response = $this->actingAs($this->admin)->get('/users/export.csv');

        $response->assertOk();
        $content = $response->streamedContent();

        // UTF-8 BOM.
        $this->assertSame("\xEF\xBB\xBF", substr($content, 0, 3));

        $lines = explode("\n", substr($content, 3));
        // Кавычки вокруг полей с пробелами — валидный CSV; проверяем распарсенные значения.
        $this->assertSame(
            ['Имя', 'Телефон', 'Email', 'Команда', 'Статус', 'Дата регистрации'],
            str_getcsv($lines[0], ';'),
        );

        $row = collect(explode("\n", substr($content, 3)))
            ->map(fn ($line) => str_getcsv($line, ';'))
            ->first(fn ($fields) => ($fields[2] ?? null) === $user->email);

        $this->assertNotNull($row, 'строка пользователя в CSV');
        $this->assertSame('Алима Сериккызы', $row[0]);
        $this->assertSame('+7 (701) 123-45-67', $row[1]);
        $this->assertSame('', $row[3]);
        $this->assertSame('Активен', $row[4]);
    }

    public function test_block_requires_reason(): void
    {
        $target = User::factory()->create();

        $this->actingAs($this->admin)->post("/users/{$target->id}/block", [
            'reason' => 'коротко',
        ])->assertSessionHasErrors('reason');

        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_admin_cannot_be_blocked_including_self(): void
    {
        $response = $this->actingAs($this->admin)->followingRedirects()
            ->post("/users/{$this->admin->id}/block", ['reason' => 'Причина блокировки админа']);

        $response->assertOk();
        $response->assertSee(__('messages.block_admin_forbidden'));
        $this->assertFalse($this->admin->fresh()->is_blocked);
    }

    public function test_captain_with_members_cannot_be_blocked(): void
    {
        $captain = User::factory()->create();
        $team = $this->makeTeamWithMembers(2, $captain);

        $response = $this->actingAs($this->admin)->followingRedirects()
            ->post("/users/{$captain->id}/block", ['reason' => 'Причина блокировки капитана']);

        $response->assertOk();
        $response->assertSee(__('messages.block_captain_with_members'));
        $this->assertFalse($captain->fresh()->is_blocked);
        $this->assertFalse($team->fresh()->is_dissolved);
    }

    public function test_blocking_sole_member_dissolves_team(): void
    {
        $captain = User::factory()->create();
        $team = $this->makeTeamWithMembers(1, $captain);

        $response = $this->actingAs($this->admin)->post("/users/{$captain->id}/block", [
            'reason' => 'Причина блокировки одиночки',
        ]);

        $response->assertRedirect();
        $this->assertTrue($captain->fresh()->is_blocked);
        $this->assertTrue($team->fresh()->is_dissolved);

        $membership = TeamMembership::query()->where('user_id', $captain->id)->firstOrFail();
        $this->assertNotNull($membership->left_at);
        $this->assertSame(MembershipLeaveReason::TeamDissolved, $membership->leave_reason);
    }

    public function test_blocking_regular_member_removes_from_team(): void
    {
        $team = $this->makeTeamWithMembers(2);
        $member = User::factory()->create();
        TeamMembership::create(['user_id' => $member->id, 'team_id' => $team->id, 'joined_at' => now()]);

        $response = $this->actingAs($this->admin)->post("/users/{$member->id}/block", [
            'reason' => 'Причина блокировки участника',
        ]);

        $response->assertRedirect();
        $this->assertTrue($member->fresh()->is_blocked);

        $membership = TeamMembership::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertNotNull($membership->left_at);
        $this->assertSame(MembershipLeaveReason::Blocked, $membership->leave_reason);

        // Команда не расформирована.
        $this->assertFalse($team->fresh()->is_dissolved);
    }

    public function test_blocked_user_session_is_terminated(): void
    {
        $target = User::factory()->create();

        // Активная сессия заблокированного пользователя.
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'blocked-user-session-000000000000000000000000',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(''),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->admin)->post("/users/{$target->id}/block", [
            'reason' => 'Причина блокировки для сессии',
        ]);

        $this->assertNull(\Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $target->id)->first());
    }
}
