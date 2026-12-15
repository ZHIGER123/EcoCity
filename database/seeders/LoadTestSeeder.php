<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Нагрузочный сидер (вне Приложения А). Запускается ОТДЕЛЬНО, не входит
 * в migrate:fresh --seed:
 *
 *     php artisan db:seed --class=LoadTestSeeder
 *
 * Создаёт 2000 пользователей, 300 команд и 200 мероприятий с регистрациями.
 * Существующие данные не трогает: собственные префиксы email/названий
 * исключают конфликты уникальности. Списки страниц должны строиться
 * быстрее секунды (проверка N+1).
 */
class LoadTestSeeder extends Seeder
{
    private const USERS = 2000;

    private const TEAMS = 300;

    private const TEAM_SIZE = 5;

    private const EVENTS = 200;

    public function run(): void
    {
        $password = Hash::make('loadpass1');
        $now = Carbon::now();

        // --- Пользователи ---------------------------------------------------------

        $start = User::max('id') + 1;
        $rows = [];
        foreach (range(0, self::USERS - 1) as $i) {
            $rows[] = [
                'name' => sprintf('Нагрузочный пользователь %d', $i + 1),
                'email' => sprintf('load%04d@loadtest.wsk', $i + 1),
                'phone' => sprintf('+7901%07d', $start + $i),
                'password' => $password,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $userIds = User::where('email', 'like', 'load%@loadtest.wsk')
            ->orderBy('id')
            ->pluck('id');
        $captainIds = $userIds->slice(0, self::TEAMS)->values();
        $memberIds = $userIds->slice(self::TEAMS, self::TEAMS * self::TEAM_SIZE)->values();

        // --- Команды ---------------------------------------------------------------

        $rows = [];
        foreach ($captainIds as $i => $captainId) {
            $rows[] = [
                'name' => sprintf('Нагрузочная команда %03d', $i + 1),
                'description' => 'Команда нагрузочного тестирования.',
                'captain_id' => $captainId,
                'is_dissolved' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('teams')->insert($rows);

        $teams = Team::where('name', 'like', 'Нагрузочная команда%')
            ->orderBy('id')
            ->get();

        // --- Членство ---------------------------------------------------------------

        $rows = [];
        $memberIndex = 0;
        foreach ($teams as $team) {
            foreach (range(0, self::TEAM_SIZE - 1) as $memberNumber) {
                $rows[] = [
                    'user_id' => $memberNumber === 0
                        ? $team->captain_id
                        : $memberIds[$memberIndex++],
                    'team_id' => $team->id,
                    'joined_at' => $now->copy()->subDays(30),
                    'left_at' => null,
                    'leave_reason' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('team_memberships')->insert($chunk);
        }

        // --- Мероприятия и регистрации ----------------------------------------------

        $directions = ActivityDirection::orderBy('id')->pluck('id');
        $statuses = [
            EventStatus::RegistrationOpen,
            EventStatus::RegistrationClosed,
            EventStatus::Completed,
        ];

        $rows = [];
        foreach (range(1, self::EVENTS) as $i) {
            $startsAt = $now->copy()->addDays(($i % 40) - 10)->setTime(10, 0);
            $rows[] = [
                'activity_direction_id' => $directions[$i % $directions->count()],
                'title' => sprintf('Нагрузочное мероприятие %03d', $i),
                'description' => 'Описание нагрузочного мероприятия для проверки производительности списков.',
                'address' => sprintf('г. Алматы, тестовый адрес №%d', $i),
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHours(3),
                'registration_starts_at' => $startsAt->copy()->subDays(10),
                'registration_ends_at' => $startsAt->copy()->subDay(),
                'max_participants' => 100,
                'status' => $statuses[$i % 3]->value,
                'cancel_reason' => null,
                'image_preview_path' => null,
                'image_full_path' => null,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('events')->insert($rows);

        $events = Event::where('title', 'like', 'Нагрузочное мероприятие%')
            ->orderBy('id')
            ->get();

        // Регистрации: первые команды попадают в подтверждённые, следующие — в лист ожидания.
        $rows = [];
        foreach ($events as $index => $event) {
            $registeredTeams = $teams->slice($index % 50, 12);
            $confirmed = intdiv($event->max_participants, self::TEAM_SIZE);

            foreach ($registeredTeams as $position => $team) {
                $isConfirmed = $position < $confirmed;
                $rows[] = [
                    'event_id' => $event->id,
                    'team_id' => $team->id,
                    'status' => $isConfirmed
                        ? RegistrationStatus::Confirmed->value
                        : RegistrationStatus::Waitlist->value,
                    'team_size' => self::TEAM_SIZE,
                    'waitlisted_at' => $isConfirmed ? null : $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            EventRegistration::insert($chunk);
        }

        $this->command?->info(sprintf(
            'Нагрузочные данные: %d пользователей, %d команд, %d мероприятий, %d регистраций.',
            self::USERS, self::TEAMS, self::EVENTS, count($rows),
        ));
    }
}
