<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\StatsCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Отметка присутствия (п. 8.6): одна форма с флажками, один POST;
 * правки — 7 дней после окончания; сохранение сбрасывает кэш статистики.
 */
class EventAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private EventRegistration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->event, $this->registration] = $this->makeCompletedEvent();
    }

    /**
     * Завершённое мероприятие (2 дня назад) с подтверждённой
     * регистрацией и снимком состава (4 участника).
     *
     * @return array{0: Event, 1: EventRegistration}
     */
    private function makeCompletedEvent(?Carbon $startsAt = null): array
    {
        $startsAt ??= now()->subDays(2)->setHour(10)->setMinute(0)->setSecond(0);

        $event = Event::factory()->withLimit(20)->create([
            'status' => EventStatus::Completed->value,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'registration_starts_at' => $startsAt->copy()->subDays(5),
            'registration_ends_at' => $startsAt->copy()->subDays(2),
        ]);

        $team = Team::factory()->create();
        TeamMembership::factory()->forTeam($team)->count(3)->create();

        $registration = EventRegistration::query()->create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Confirmed,
            'team_size' => 4,
        ]);
        $registration->syncParticipants($team);

        return [$event, $registration];
    }

    /** Одна форма с флажками сохраняется одним POST (п. 8.6). */
    public function test_attendance_marks_saved_with_single_post(): void
    {
        $participants = $this->registration->participants;
        $presentIds = $participants->take(3)->pluck('id')->values();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/events/'.$this->event->id.'/attendance', [
                'present' => $presentIds->all(),
            ])
            ->assertRedirect('/events/'.$this->event->id)
            ->assertSessionHas('success');

        $this->assertSame(4, $this->registration->participants()->with('attendanceMark')->get()
            ->filter(fn ($p) => $p->attendanceMark !== null)->count());

        foreach ($this->registration->participants as $participant) {
            $this->assertSame(
                $presentIds->contains($participant->id),
                $participant->attendanceMark->present,
            );
        }
    }

    /** Отметка доступна только для завершённых мероприятий (п. 8.6). */
    public function test_attendance_only_for_completed_events(): void
    {
        $this->event->forceFill(['status' => EventStatus::RegistrationClosed->value])->save();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/events/'.$this->event->id.'/attendance', ['present' => []])
            ->assertSessionHasErrors();

        $this->assertSame(
            __('messages.attendance_only_completed'),
            session('errors')->getBag('default')->first(),
        );
    }

    /** Правки — 7 дней после окончания, потом только просмотр. */
    public function test_attendance_window_closes_after_seven_days(): void
    {
        // Окончание 8 дней назад — все даты согласованы через фабрику.
        [$event, $registration] = $this->makeCompletedEvent(now()->subDays(8));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/events/'.$event->id.'/attendance', ['present' => []])
            ->assertSessionHasErrors();

        $this->assertSame(
            __('messages.attendance_window_closed'),
            session('errors')->getBag('default')->first(),
        );
        $this->assertSame(0, $registration->participants()->with('attendanceMark')->get()
            ->filter(fn ($p) => $p->attendanceMark !== null)->count());
    }

    /** Сохранение отметок сбрасывает кэш статистики главной страницы (п. 8.6). */
    public function test_saving_marks_flushes_stats_cache(): void
    {
        Cache::put(StatsCache::KEY, ['volunteers' => 42], 600);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/events/'.$this->event->id.'/attendance', ['present' => []]);

        $this->assertTrue(Cache::missing(StatsCache::KEY));
    }

    /** Отметка присутствия — только администратор (п. 8.6). */
    public function test_non_admin_receives_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/events/'.$this->event->id.'/attendance', ['present' => []])
            ->assertForbidden();

        $this->assertSame(0, $this->registration->participants()->with('attendanceMark')->get()
            ->filter(fn ($p) => $p->attendanceMark !== null)->count());
    }
}
