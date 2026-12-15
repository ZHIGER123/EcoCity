<?php

namespace Tests\Feature\Admin;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\AttendanceMark;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationParticipant;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Отчёты и экспорт (п. 10, модуль G): только администратор,
 * агрегирующие GROUP BY-запросы, CSV с BOM и «;» (п. 5.5).
 */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * Сводные данные по двум направлениям сходятся с фикстурами.
     */
    public function test_summary_aggregates_match_fixtures(): void
    {
        [$directionA, $directionB] = $this->makeFixtures();

        $report = app(ReportService::class)->summaryByDirection(null, null);

        $rowA = $report->firstWhere('direction.id', $directionA->id);
        $rowB = $report->firstWhere('direction.id', $directionB->id);

        // Направление A: 2 завершённых + черновик + отменено.
        $this->assertSame(4, $rowA->events_total);
        $this->assertSame(2, $rowA->events_by_status[EventStatus::Completed->value]);
        $this->assertSame(1, $rowA->events_by_status[EventStatus::Draft->value]);
        $this->assertSame(1, $rowA->events_by_status[EventStatus::Cancelled->value]);
        $this->assertSame(0, $rowA->events_by_status[EventStatus::RegistrationOpen->value] ?? 0);

        // Уникальные команды: 3 (T1, T2 на первом, T3 на втором);
        // уникальные участники: 6 (u1 повторяется на двух мероприятиях).
        $this->assertSame(3, $rowA->unique_teams);
        $this->assertSame(6, $rowA->unique_participants);

        // Средняя заполняемость: (5/10 + 2/5) / 2 = 45%.
        $this->assertSame(45.0, $rowA->avg_fill_percent);

        // Присутствие: 5 из 7 отметок = 71.4%.
        $this->assertSame(7, $rowA->attendance_marks_total);
        $this->assertSame(5, $rowA->attendance_present);
        $this->assertSame(71.4, $rowA->attendance_percent);

        // Направление B: одно открытое мероприятие без отметок.
        $this->assertSame(1, $rowB->events_total);
        $this->assertSame(1, $rowB->unique_teams);
        $this->assertSame(2, $rowB->unique_participants);
        $this->assertSame(50.0, $rowB->avg_fill_percent);
        $this->assertNull($rowB->attendance_percent);
    }

    /**
     * Период «с — по» по дате проведения: прошедшие мероприятия не попадают.
     */
    public function test_period_filter_excludes_events_outside_range(): void
    {
        $this->makeFixtures();

        $report = app(ReportService::class)
            ->summaryByDirection(now()->addDays(30)->toDateString(), null);

        $this->assertTrue($report->every(fn ($row): bool => $row->events_total === 0));
        $this->assertTrue(app(ReportService::class)->topVolunteers(now()->addDays(30)->toDateString(), null, 10)->isEmpty());
    }

    /**
     * Топ-10 волонтёров по посещениям за период: сортировка по числу посещений.
     */
    public function test_top_volunteers_ordered_by_attendance_count(): void
    {
        $this->makeFixtures();

        $top = app(ReportService::class)->topVolunteers(null, null, 10);

        // u1 присутствовал на двух мероприятиях, остальные — не более одного;
        // отсутствовавшие и админы в топ не попадают.
        $this->assertCount(4, $top);
        $this->assertSame('Аня Аня', $top[0]->name);
        $this->assertSame(2, $top[0]->attended_events);
        $this->assertSame(1, $top[1]->attended_events);
        $this->assertSame(1, $top[2]->attended_events);
        $this->assertSame(1, $top[3]->attended_events);
    }

    public function test_admin_gets_200_on_report_pages(): void
    {
        [, , $event] = $this->makeFixtures();

        $this->actingAs($this->admin)->get('/reports')->assertOk();
        $this->actingAs($this->admin)->get('/reports/events/'.$event->id)->assertOk();
        $this->actingAs($this->admin)->get('/reports/events/'.$event->id.'.csv')->assertOk();
    }

    public function test_volunteer_gets_403_and_guest_redirects_on_reports(): void
    {
        [, , $event] = $this->makeFixtures();
        $volunteer = User::factory()->create();

        $this->actingAs($volunteer)->get('/reports')->assertForbidden();
        $this->actingAs($volunteer)->get('/reports/events/'.$event->id)->assertForbidden();
        $this->actingAs($volunteer)->get('/reports/events/'.$event->id.'.csv')->assertForbidden();

        // Гость тоже получает 403 (п. 10: отчёты только для администратора).
        $this->get('/reports')->assertForbidden();
    }

    public function test_missing_event_report_is_404(): void
    {
        $this->actingAs($this->admin)->get('/reports/events/999999')->assertNotFound();
        $this->actingAs($this->admin)->get('/reports/events/999999.csv')->assertNotFound();
    }

    /**
     * CSV: UTF-8 с BOM, разделитель «;», русские заголовки,
     * данные снимка и отметок присутствия (п. 5.5, 10).
     */
    public function test_event_csv_has_bom_semicolons_and_snapshot_data(): void
    {
        [, , $event] = $this->makeFixtures();

        $content = $this->actingAs($this->admin)
            ->get('/reports/events/'.$event->id.'.csv')
            ->assertOk()
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $lines = preg_split('/\r\n|\r|\n/', $content, -1, PREG_SPLIT_NO_EMPTY);

        $this->assertSame("\xEF\xBB\xBF".'Команда;Участник;Телефон;Email;Присутствовал', $lines[0]);

        // 5 участников снимка E1 + пустая строка + 5 строк итогов.
        $this->assertCount(11, $lines);

        // fputcsv берёт в кавычки поля с пробелами — сравниваем без кавычек.
        $plain = str_replace('"', '', $content);
        $this->assertStringContainsString('Первая команда;Аня Аня;', $plain);
        $this->assertStringContainsString(';Да', $plain);
        $this->assertStringContainsString(';Нет', $plain);
        $this->assertStringContainsString('Итого участников снимка;5', $plain);
        $this->assertStringContainsString('Присутствовали;4', $plain);
        $this->assertStringContainsString('Отсутствовали;1', $plain);
        $this->assertStringContainsString('Заполняемость;50%', $plain);
    }

    /**
     * Фикстуры двух направлений (п. 10):
     *
     * Направление A: завершённое E1 (лимит 10, команды 3+2, u1 в обеих),
     * завершённое E2 (лимит 5, команда 2, в составе u1), черновик, отменённое.
     * Направление B: открытое E5 (лимит 4, команда 2).
     *
     * @return array{0: ActivityDirection, 1: ActivityDirection, 2: Event}
     */
    private function makeFixtures(): array
    {
        $directionA = ActivityDirection::create(['name' => 'Субботники']);
        $directionB = ActivityDirection::create(['name' => 'Посадки']);

        $users = collect(range(1, 8))->map(fn (int $i): User => User::factory()->create([
            'name' => ['Аня Аня', 'Борис Б', 'Вера В', 'Глеб Г', 'Дина Д', 'Егор Е', 'Женя Ж', 'Зина З'][$i - 1],
        ]));

        // E1: завершено 2 дня назад, лимит 10, подтверждено 3 + 2 = 5 мест (50%).
        // Капитан команды — первый участник (Factory автоматически создаёт членство капитана).
        $e1 = Event::factory()->withLimit(10)->status(EventStatus::Completed)
            ->heldAt(now()->subDays(2))->create(['activity_direction_id' => $directionA->id]);
        $t1 = Team::factory()->forCaptain($users[0])->create(['name' => 'Первая команда']);
        $this->addMembers($t1, [$users[1], $users[2]]);
        $this->register($e1, $t1, 3);
        $t2 = Team::factory()->forCaptain($users[3])->create(['name' => 'Вторая команда']);
        $this->addMembers($t2, [$users[4]]);
        $this->register($e1, $t2, 2);

        // Отметки E1: Аня, Борис, Глеб, Дина присутствовали, Вера — нет.
        $this->markAttendance($e1, [
            $users[0]->id => true, $users[1]->id => true, $users[2]->id => false,
            $users[3]->id => true, $users[4]->id => true,
        ]);

        // E2: завершено вчера, лимит 5, подтверждено 2 места (40%), Аня снова присутствовала.
        $e2 = Event::factory()->withLimit(5)->status(EventStatus::Completed)
            ->heldAt(now()->subDay())->create(['activity_direction_id' => $directionA->id]);

        // Аня переходит из T1 в T3: активное членство одно (индекс БД),
        // последовательные членства допустимы — уникальность участников считается по user_id.
        TeamMembership::query()
            ->where('user_id', $users[0]->id)
            ->whereNull('left_at')
            ->update(['left_at' => now()->subDays(5), 'leave_reason' => 'voluntary']);

        // Капитан T3 — Егор (уникальность капитана: teams_captain_id_unique).
        $t3 = Team::factory()->forCaptain($users[5])->create(['name' => 'Третья команда']);
        $this->addMembers($t3, [$users[0]]);
        $this->register($e2, $t3, 2);
        $this->markAttendance($e2, [$users[0]->id => true, $users[5]->id => false]);

        // Черновик и отменённое — влияют только на счётчик статусов.
        Event::factory()->withLimit(8)->status(EventStatus::Draft)
            ->heldAt(now()->addDays(3))->create(['activity_direction_id' => $directionA->id]);
        Event::factory()->cancelled()->heldAt(now()->addDays(5))
            ->create(['activity_direction_id' => $directionA->id]);

        // E5: открытое мероприятие направления B, заполнение 2/4 = 50%.
        Event::factory()->withLimit(4)->status(EventStatus::RegistrationOpen)
            ->heldAt(now()->addDays(7))->create(['activity_direction_id' => $directionB->id]);
        $t4 = Team::factory()->forCaptain($users[6])->create(['name' => 'Четвёртая команда']);
        $this->addMembers($t4, [$users[7]]);
        $this->register(
            Event::query()->where('activity_direction_id', $directionB->id)->firstOrFail(),
            $t4,
            2,
        );

        return [$directionA, $directionB, $e1];
    }

    private function register(Event $event, Team $team, int $teamSize): EventRegistration
    {
        $registration = EventRegistration::query()->create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Confirmed,
            'team_size' => $teamSize,
        ]);
        $registration->syncParticipants($team);

        return $registration;
    }

    /** Дополнительные члены команды — капитан уже состоит (Factory). */
    private function addMembers(Team $team, array $users): void
    {
        foreach ($users as $user) {
            TeamMembership::create([
                'user_id' => $user->id,
                'team_id' => $team->id,
                'joined_at' => now()->subDays(10),
            ]);
        }
    }

    /** @param array<int, bool> $presentByUser — user_id => присутствовал */
    private function markAttendance(Event $event, array $presentByUser): void
    {
        $participants = RegistrationParticipant::query()
            ->whereIn('registration_id', $event->registrations()->select('id'))
            ->get();

        foreach ($participants as $participant) {
            AttendanceMark::create([
                'registration_participant_id' => $participant->id,
                'present' => $presentByUser[$participant->user_id] ?? false,
                'marked_by' => $this->admin->id,
            ]);
        }
    }
}
