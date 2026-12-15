<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Notifications\RegistrationConfirmed;
use App\Services\EventRegistrationService;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Основные правила регистрации (п. 8.1, 8.2) — тесты п. 12.1 №№6–10
 * и контрольные сценарии Приложения В.
 */
class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** Команда с заданным числом участников (капитан + остальные). */
    private function makeTeam(int $members): Team
    {
        $team = Team::factory()->create();

        // Капитан уже участник (TeamFactory::configure); добираем остальных.
        TeamMembership::factory()->forTeam($team)->count(max(0, $members - 1))->create();

        return $team;
    }

    /** Мероприятие с открытой регистрацией «сейчас». */
    private function openEvent(int $limit): Event
    {
        return Event::factory()->withLimit($limit)->create();
    }

    /** Тест 12.1 №7 (часть): недостаток мест не подтверждает регистрацию. */
    public function test_insufficient_seats_are_not_confirmed(): void
    {
        $event = $this->openEvent(10);
        $teamA = $this->makeTeam(6);
        $teamB = $this->makeTeam(6);

        app(EventRegistrationService::class)->register($event, $teamA, $teamA->captain);

        $response = $this->actingAs($teamB->captain)
            ->from('/events/'.$event->id)
            ->post('/events/'.$event->id.'/registrations');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.not_enough_places', ['required' => 6, 'available' => 4]),
            session('errors')->getBag('default')->first(),
        );

        // Регистрация не создана, места не заняты.
        $this->assertSame(1, $event->registrations()->count());
        $this->assertSame(6, $event->occupiedSeatsByPeople());
    }

    /** Места считаются по людям, а не по командам (п. 8.2). */
    public function test_places_are_counted_by_people(): void
    {
        $event = $this->openEvent(20);
        $teamA = $this->makeTeam(5);
        $teamB = $this->makeTeam(5);

        app(EventRegistrationService::class)->register($event, $teamA, $teamA->captain);
        app(EventRegistrationService::class)->register($event, $teamB, $teamB->captain);

        // Две команды — 10 занятых мест, свободно 10.
        $this->assertSame(10, $event->occupiedSeatsByPeople());
        $this->assertSame(10, $event->freeSeats());
        $this->assertSame(2, $event->registrations()->confirmed()->count());
    }

    /** Тест 12.1 №8: пересечение по времени отклонено. */
    public function test_time_overlap_is_rejected(): void
    {
        // Окно регистрации оставляем вокруг «сейчас» (заводские значения),
        // сдвигаем только период проведения.
        $eventA = Event::factory()->withLimit(20)->create([
            'starts_at' => $start = now()->addDays(7)->setHour(10)->setMinute(0)->setSecond(0),
            'ends_at' => $start->copy()->addHours(3),
        ]);
        $team = $this->makeTeam(3);

        app(EventRegistrationService::class)->register($eventA, $team, $team->captain);

        // Пересекается с eventA (10:00–13:00 против 12:00–16:00).
        $eventB = Event::factory()->withLimit(20)->create([
            'starts_at' => $start->copy()->setHour(12),
            'ends_at' => $start->copy()->setHour(16),
        ]);

        $response = $this->actingAs($team->captain)
            ->post('/events/'.$eventB->id.'/registrations');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.time_conflict', ['team' => $team->name, 'event' => $eventA->title]),
            session('errors')->getBag('default')->first(),
        );
        $this->assertSame(0, $eventB->registrations()->count());

        // Примыкающий интервал (13:00–16:00) не пересекается — регистрируется.
        $eventC = Event::factory()->withLimit(20)->create([
            'starts_at' => $start->copy()->setHour(13),
            'ends_at' => $start->copy()->setHour(16),
        ]);

        $this->actingAs($team->captain)
            ->post('/events/'.$eventC->id.'/registrations')
            ->assertSessionHasNoErrors();

        $this->assertSame(RegistrationStatus::Confirmed, $eventC->registrations()->first()->status);
    }

    /** Тест 12.1 №9: меньше min_team_size — отклонено. */
    public function test_below_min_team_size_is_rejected(): void
    {
        $event = $this->openEvent(20);
        $team = Team::factory()->create(); // только капитан — 1 участник

        $response = $this->actingAs($team->captain)
            ->post('/events/'.$event->id.'/registrations');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.too_few_participants', ['min' => (int) config('ecocity.min_team_size')]),
            session('errors')->getBag('default')->first(),
        );
        $this->assertSame(0, $event->registrations()->count());
    }

    /** Тест 12.1 №10: регистрация после конца периода отклонена БЕЗ планировщика. */
    public function test_registration_after_period_end_is_rejected_without_scheduler(): void
    {
        $event = Event::factory()->withLimit(20)->create([
            // Статус ещё «Регистрация открыта» — планировщик не успел закрыть.
            'registration_ends_at' => now()->subDay(),
        ]);

        $team = $this->makeTeam(3);

        $response = $this->actingAs($team->captain)
            ->post('/events/'.$event->id.'/registrations');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.registration_closed', ['event' => $event->title]),
            session('errors')->getBag('default')->first(),
        );
        $this->assertSame(0, $event->registrations()->count());
    }

    /** Регистрация до начала периода — сообщение «Регистрация начнётся …». */
    public function test_registration_before_start_shows_start_time(): void
    {
        $event = Event::factory()->withLimit(20)->create([
            'registration_starts_at' => now()->addDay(),
            'registration_ends_at' => now()->addDays(5),
        ]);

        $team = $this->makeTeam(3);

        $response = $this->actingAs($team->captain)
            ->post('/events/'.$event->id.'/registrations');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.registration_not_started', [
                'event' => $event->title,
                'datetime' => Format::datetime($event->registration_starts_at),
            ]),
            session('errors')->getBag('default')->first(),
        );
    }

    /** Повторная действующая регистрация отклонена; после отмены — возможна. */
    public function test_duplicate_active_registration_is_rejected_until_cancelled(): void
    {
        $event = $this->openEvent(20);
        $team = $this->makeTeam(3);
        $service = app(EventRegistrationService::class);

        $service->register($event, $team, $team->captain);

        $response = $this->actingAs($team->captain)
            ->post('/events/'.$event->id.'/registrations');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.already_registered', ['team' => $team->name]),
            session('errors')->getBag('default')->first(),
        );

        // После отмены команда может зарегистрироваться повторно (п. 8.1).
        $registration = $event->registrations()->active()->first();
        $service->cancel($registration, $team->captain);

        $reRegistered = $service->register($event, $team, $team->captain);
        $this->assertSame(RegistrationStatus::Confirmed, $reRegistered->status);
        $this->assertSame(2, $event->registrations()->count());
        $this->assertSame(1, $event->registrations()->active()->count());
    }

    /** Не-капитан получает 403; капитан другой команды регистрирует СВОЮ команду. */
    public function test_non_captain_receives_403(): void
    {
        $event = $this->openEvent(20);
        $team = $this->makeTeam(3);
        $member = $team->activeMemberships()->where('user_id', '!=', $team->captain_id)->first()->user;

        $this->actingAs($member)
            ->post('/events/'.$event->id.'/registrations')
            ->assertForbidden();
        $this->assertSame(0, $event->registrations()->count());

        // Капитан другой команды регистрирует свою — успех, лимит общий.
        $other = $this->makeTeam(3);

        $this->actingAs($other->captain)
            ->post('/events/'.$event->id.'/registrations')
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $event->occupiedSeatsByPeople());
    }

    /** Регистрация создаёт снимок состава и уведомляет всех участников (п. 8.5, 9.1). */
    public function test_registration_creates_snapshot_and_notifies_participants(): void
    {
        Notification::fake();

        $event = $this->openEvent(20);
        $team = $this->makeTeam(4);

        $this->actingAs($team->captain)
            ->post('/events/'.$event->id.'/registrations')
            ->assertSessionHasNoErrors();

        $registration = $event->registrations()->confirmed()->firstOrFail();

        $this->assertSame(4, $registration->participants()->count());
        $this->assertSame(4, $registration->team_size);

        Notification::assertSentTimes(RegistrationConfirmed::class, 4);
    }

    /** Капитан не может отменить регистрацию при закрытой регистрации (п. 8.1). */
    public function test_captain_cannot_cancel_when_registration_closed(): void
    {
        $event = $this->openEvent(20);
        $team = $this->makeTeam(3);

        app(EventRegistrationService::class)->register($event, $team, $team->captain);

        $event->forceFill(['status' => EventStatus::RegistrationClosed->value])->save();

        $response = $this->actingAs($team->captain)
            ->from('/events/'.$event->id)
            ->post('/events/'.$event->id.'/registrations/'.$event->registrations()->active()->first()->id.'/cancel');

        $response->assertSessionHasErrors();
        $this->assertSame(
            __('messages.registration_closed', ['event' => $event->title]),
            session('errors')->getBag('default')->first(),
        );
        $this->assertSame(1, $event->registrations()->active()->count());
    }

    /** Капитан отменяет регистрацию — статус «Отменена командой». */
    public function test_captain_cancels_registration(): void
    {
        $event = $this->openEvent(20);
        $team = $this->makeTeam(3);

        app(EventRegistrationService::class)->register($event, $team, $team->captain);

        $registration = $event->registrations()->active()->first();

        $this->actingAs($team->captain)
            ->post('/events/'.$event->id.'/registrations/'.$registration->id.'/cancel')
            ->assertRedirect('/events/'.$event->id)
            ->assertSessionHas('success');

        $this->assertSame(RegistrationStatus::CancelledByTeam, $registration->fresh()->status);
        $this->assertSame(0, $event->occupiedSeatsByPeople());
    }
}
