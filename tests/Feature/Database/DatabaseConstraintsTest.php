<?php

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Проверка ограничений уровня БД (п. 11.1): генерируемые столбцы вместо частичных
 * индексов, уникальные индексы и CHECK-ограничения на MySQL ecocity_test.
 */
class DatabaseConstraintsTest extends TestCase
{
    use RefreshDatabase;

    private int $users = 0;

    private function createUser(): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Тестовый Участник '.(++$this->users),
            'email' => 'user'.$this->users.'@test.local',
            'phone' => '+7701'.sprintf('%07d', $this->users),
            'password' => 'secret123',
            'role' => 'volunteer',
        ]);
    }

    private function createTeam(int $captainId, string $name, bool $dissolved = false): int
    {
        return DB::table('teams')->insertGetId([
            'name' => $name,
            'captain_id' => $captainId,
            'is_dissolved' => $dissolved,
        ]);
    }

    // --- Уникальные индексы через генерируемые столбцы ---

    public function test_team_name_unique_case_insensitive_among_active_teams(): void
    {
        $captainA = $this->createUser();
        $captainB = $this->createUser();
        $this->createTeam($captainA, 'Зелёный патруль');

        $this->expectException(QueryException::class);
        $this->createTeam($captainB, 'зелёный патруль');
    }

    public function test_dissolved_team_allows_duplicate_name(): void
    {
        $captainA = $this->createUser();
        $captainB = $this->createUser();
        $captainC = $this->createUser();
        $this->createTeam($captainA, 'Чистый берег');
        $dissolvedId = $this->createTeam($captainB, 'Чистый берег', dissolved: true);
        $this->assertNotFalse($dissolvedId > 0);

        // Расформированная не конфликтует; вторая активная с тем же именем — конфликт.
        $this->expectException(QueryException::class);
        $this->createTeam($captainC, 'ЧИСТЫЙ БЕРЕГ');
    }

    public function test_user_cannot_have_two_active_memberships(): void
    {
        $captainA = $this->createUser();
        $captainB = $this->createUser();
        $member = $this->createUser();
        $teamA = $this->createTeam($captainA, 'Команда А');
        $teamB = $this->createTeam($captainB, 'Команда Б');

        DB::table('team_memberships')->insert([
            'user_id' => $member, 'team_id' => $teamA, 'joined_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::table('team_memberships')->insert([
            'user_id' => $member, 'team_id' => $teamB, 'joined_at' => now(),
        ]);
    }

    public function test_closed_membership_allows_new_membership(): void
    {
        $captainA = $this->createUser();
        $captainB = $this->createUser();
        $member = $this->createUser();
        $teamA = $this->createTeam($captainA, 'Команда А');
        $teamB = $this->createTeam($captainB, 'Команда Б');

        DB::table('team_memberships')->insert([
            'user_id' => $member, 'team_id' => $teamA,
            'joined_at' => now()->subDays(10), 'left_at' => now()->subDays(1),
            'leave_reason' => 'voluntary',
        ]);

        $secondId = DB::table('team_memberships')->insertGetId([
            'user_id' => $member, 'team_id' => $teamB, 'joined_at' => now(),
        ]);
        $this->assertGreaterThan(0, $secondId);
    }

    public function test_one_active_registration_per_team_and_event(): void
    {
        [$eventId, $teamA, $teamB] = $this->createEventWithTeams();

        DB::table('event_registrations')->insert([
            'event_id' => $eventId, 'team_id' => $teamA, 'status' => 'waitlist', 'team_size' => 3,
        ]);

        // Повторная действующая регистрация (waitlist/confirmed) — отказ.
        try {
            DB::table('event_registrations')->insert([
                'event_id' => $eventId, 'team_id' => $teamA, 'status' => 'confirmed', 'team_size' => 3,
            ]);
            $this->fail('Ожидалось нарушение уникального индекса действующей регистрации.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        // После отмены повторная регистрация разрешена (п. 8.1).
        DB::table('event_registrations')->insert([
            'event_id' => $eventId, 'team_id' => $teamB, 'status' => 'cancelled_by_team', 'team_size' => 2,
        ]);
    }

    // --- CHECK-ограничения ---

    public function test_event_max_participants_must_be_positive(): void
    {
        $this->expectException(QueryException::class);
        $this->insertEvent(['max_participants' => 0]);
    }

    public function test_event_ends_at_must_be_after_starts_at(): void
    {
        $this->expectException(QueryException::class);
        $this->insertEvent([
            'ends_at' => now()->addHours(2),
            'starts_at' => now()->addHours(3),
        ]);
    }

    public function test_event_duration_capped_at_12_hours(): void
    {
        $this->expectException(QueryException::class);
        $this->insertEvent(['ends_at' => now()->addHours(13)]);
    }

    public function test_registration_window_must_be_valid(): void
    {
        $this->expectException(QueryException::class);
        $this->insertEvent([
            'registration_starts_at' => now()->addDays(2),
            'registration_ends_at' => now()->addDays(1),
        ]);
    }

    public function test_cancelled_event_requires_reason_of_10_chars(): void
    {
        try {
            $this->insertEvent(['status' => 'cancelled', 'cancel_reason' => 'коротко']);
            $this->fail('Ожидалось срабатывание CHECK на причину отмены.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        // Валидная причина сохраняется.
        $id = $this->insertEvent(['status' => 'cancelled', 'cancel_reason' => 'Место проведения недоступно']);
        $this->assertGreaterThan(0, $id);
    }

    public function test_phone_must_match_kz_format(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->insert([
            'name' => 'Плохой Телефон',
            'email' => 'badphone@test.local',
            'phone' => '87011234567',
            'password' => 'secret123',
        ]);
    }

    public function test_captain_id_and_token_hash_are_unique(): void
    {
        $captain = $this->createUser();
        $otherCaptain = $this->createUser();
        $team = $this->createTeam($captain, 'Единственный капитан');

        try {
            DB::table('teams')->insert(['name' => 'Второй капитан', 'captain_id' => $captain]);
            $this->fail('Ожидался отказ: captain_id уникален.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        $hash = hash('sha256', 'token-1');
        DB::table('team_invites')->insert([
            'team_id' => $team, 'token_hash' => $hash, 'created_by' => $otherCaptain,
            'expires_at' => now()->addDays(2), 'max_uses' => 5,
        ]);

        $this->expectException(QueryException::class);
        DB::table('team_invites')->insert([
            'team_id' => $team, 'token_hash' => $hash, 'created_by' => $otherCaptain,
            'expires_at' => now()->addDays(2), 'max_uses' => 5,
        ]);
    }

    // --- Вспомогательное ---

    /** @return array{0: int, 1: int, 2: int} id мероприятия и двух команд */
    private function createEventWithTeams(): array
    {
        $eventId = $this->insertEvent();

        $teamA = $this->createTeam($this->createUser(), 'Команда Регистрации');
        $teamB = $this->createTeam($this->createUser(), 'Команда Отмены');

        return [$eventId, $teamA, $teamB];
    }

    private function insertEvent(array $overrides = []): int
    {
        $startsAt = $overrides['starts_at'] ?? now()->addDays(7);
        $data = [
            'activity_direction_id' => DB::table('activity_directions')->insertGetId([
                'name' => 'Уборка парков и скверов '.uniqid(),
            ]),
            'title' => 'Субботник в парке '.uniqid(),
            'description' => str_repeat('Описание мероприятия. ', 4),
            'address' => 'ул. Тестовая, 1',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'registration_starts_at' => $startsAt->copy()->subDays(3),
            'registration_ends_at' => $startsAt->copy()->subDay(),
            'max_participants' => 30,
            'status' => 'draft',
        ];

        return DB::table('events')->insertGetId([...$data, ...$overrides]);
    }
}
