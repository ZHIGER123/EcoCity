<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Notifications\WaitlistExpired;
use App\Services\EventRegistrationService;
use App\Services\EventStatusService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Лист ожидания FIFO (п. 8.3) и атомарность мест (п. 8.2) —
 * тест п. 12.1 №13 и контрольный сценарий Приложения В №14.
 */
class WaitlistTest extends TestCase
{
    use RefreshDatabase;

    private function makeTeam(int $members): Team
    {
        $team = Team::factory()->create();
        TeamMembership::factory()->forTeam($team)->count(max(0, $members - 1))->create();

        return $team;
    }

    /** Отмена регистрации подтверждает лист ожидания с сохранением позиций (п. 12.1 №13). */
    public function test_cancelled_registration_confirms_waitlist_preserving_positions(): void
    {
        $event = Event::factory()->withLimit(10)->create();
        $service = app(EventRegistrationService::class);

        $team1 = $this->makeTeam(7);
        $team2 = $this->makeTeam(6); // не помещается в 3 свободных места
        $team3 = $this->makeTeam(5);

        $service->register($event, $team1, $team1->captain);
        $service->joinWaitlist($event, $team2, $team2->captain);
        $service->joinWaitlist($event, $team3, $team3->captain);

        $this->assertSame(7, $event->occupiedSeatsByPeople());

        // Отмена освобождает 7 мест — очередь просматривается в той же транзакции.
        $service->cancel($event->registrations()->active()->where('team_id', $team1->id)->first(), $team1->captain);

        // «Зелёный патруль» (6) поместился, «Листопад» (5 > 4) сохранил позицию.
        $this->assertSame(
            RegistrationStatus::Confirmed,
            $event->registrations()->where('team_id', $team2->id)->first()->status,
        );
        $this->assertSame(
            RegistrationStatus::Waitlist,
            $event->registrations()->where('team_id', $team3->id)->first()->status,
        );
        $this->assertSame(6, $event->occupiedSeatsByPeople());

        // Позиция в листе ожидания — первая (FIFO): среди листа очередь начинается с team3.
        $this->assertSame(
            $team3->id,
            EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('status', RegistrationStatus::Waitlist->value)
                ->orderBy('waitlisted_at')
                ->first()
                ->team_id,
        );

        // Новая отмена снова запускает обработку — «Листопад» подтверждается.
        $service->cancel($event->registrations()->active()->where('team_id', $team2->id)->first(), $team2->captain);

        $this->assertSame(
            RegistrationStatus::Confirmed,
            $event->registrations()->where('team_id', $team3->id)->first()->status,
        );
    }

    /** FIFO: не поместившаяся команда сохраняет позицию, очередь продолжается (п. 8.3). */
    public function test_fifo_skips_non_fitting_team_but_keeps_processing(): void
    {
        $event = Event::factory()->withLimit(12)->create();
        $service = app(EventRegistrationService::class);

        $team1 = $this->makeTeam(8);
        $team2 = $this->makeTeam(13); // первая в очереди, не помещается в 12 мест
        $team3 = $this->makeTeam(3); // вторая в очереди, помещается

        $service->register($event, $team1, $team1->captain);
        $service->joinWaitlist($event, $team2, $team2->captain);
        $service->joinWaitlist($event, $team3, $team3->captain);

        $service->cancel($event->registrations()->active()->where('team_id', $team1->id)->first(), $team1->captain);

        // team3 подтверждена «через» не поместившуюся team2.
        $this->assertSame(RegistrationStatus::Confirmed, $event->registrations()->where('team_id', $team3->id)->first()->status);
        $this->assertSame(RegistrationStatus::Waitlist, $event->registrations()->where('team_id', $team2->id)->first()->status);
        $this->assertSame(3, $event->occupiedSeatsByPeople());
    }

    /**
     * Контрольный сценарий Приложения В №14: параллельные регистрации
     * (двойной вызов сервиса) не превышают лимит.
     */
    public function test_parallel_registrations_do_not_exceed_limit(): void
    {
        $event = Event::factory()->withLimit(6)->create();
        $service = app(EventRegistrationService::class);
        $teamA = $this->makeTeam(4);
        $teamB = $this->makeTeam(4);

        $service->register($event, $teamA, $teamA->captain);

        $this->expectException(ValidationException::class);
        $service->register($event, $teamB, $teamB->captain);
    }

    /** Первая регистрация держит FOR UPDATE строки мероприятия до конца транзакции. */
    public function test_event_row_is_locked_during_registration(): void
    {
        $event = Event::factory()->withLimit(6)->create();
        $teamA = $this->makeTeam(4);

        // Отдельное соединение — эмуляция второго параллельного запроса.
        config()->set('database.connections.mysql_parallel', config('database.connections.mysql'));

        DB::beginTransaction();
        try {
            app(EventRegistrationService::class)->register($event, $teamA, $teamA->captain);

            $parallel = DB::connection('mysql_parallel');
            $parallel->statement('SET SESSION innodb_lock_wait_timeout = 1');

            $this->expectException(QueryException::class);
            $parallel->table('events')->where('id', $event->id)->update(['max_participants' => 99]);
        } finally {
            DB::rollBack();
            DB::purge('mysql_parallel');
        }
    }

    /** Увеличение лимита при открытой регистрации подтверждает лист ожидания (п. 8.3). */
    public function test_limit_increase_confirms_waitlist(): void
    {
        $event = Event::factory()->withLimit(5)->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $service = app(EventRegistrationService::class);

        $team1 = $this->makeTeam(5);
        $team2 = $this->makeTeam(4);

        $service->register($event, $team1, $team1->captain);
        $service->joinWaitlist($event, $team2, $team2->captain);

        $this->assertSame(
            RegistrationStatus::Waitlist,
            $event->registrations()->where('team_id', $team2->id)->first()->status,
        );

        $this->actingAs($admin)
            ->post('/events/'.$event->id.'/edit', [
                'title' => $event->title,
                'activity_direction_id' => $event->activity_direction_id,
                'description' => $event->description,
                'address' => $event->address,
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
                'registration_starts_at' => $event->registration_starts_at->format('Y-m-d\TH:i'),
                'registration_ends_at' => $event->registration_ends_at->format('Y-m-d\TH:i'),
                'max_participants' => 12,
                'version' => $event->version,
            ])->assertRedirect();

        $this->assertSame(
            RegistrationStatus::Confirmed,
            $event->registrations()->where('team_id', $team2->id)->first()->status,
        );
        $this->assertSame(9, $event->occupiedSeatsByPeople());
    }

    /** Вступление в команду с подтверждённой регистрацией при закрытой регистрации — отказ (В №6). */
    public function test_approving_join_is_blocked_when_confirmed_on_closed_event(): void
    {
        $event = Event::factory()->withLimit(20)->create();
        $team = $this->makeTeam(3);
        $service = app(EventRegistrationService::class);

        $service->register($event, $team, $team->captain);
        $event->forceFill(['status' => EventStatus::RegistrationClosed->value])->save();

        $candidate = User::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forUser($candidate)->forTeam($team)->create();

        $this->actingAs($team->captain)
            ->post('/join-requests/'.$joinRequest->id.'/approve');

        // Ничего не изменилось: заявка на рассмотрении, состав прежний (п. 8.4).
        $this->assertSame(
            TeamJoinRequestStatus::Pending,
            $joinRequest->fresh()->status,
        );
        $this->assertSame(3, $team->activeMemberships()->count());
    }

    /** Рост состава обновляет снимок и пересчитывает места (п. 8.4 п. 2). */
    public function test_growth_updates_snapshot_and_recalculates_places(): void
    {
        $event = Event::factory()->withLimit(10)->create();
        $team = $this->makeTeam(3);

        app(EventRegistrationService::class)->register($event, $team, $team->captain);

        $candidate = User::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forUser($candidate)->forTeam($team)->create();

        $this->actingAs($team->captain)
            ->post('/join-requests/'.$joinRequest->id.'/approve')
            ->assertSessionHas('success');

        $registration = $event->registrations()->confirmed()->first();

        $this->assertSame(4, $registration->team_size);
        $this->assertSame(4, $registration->participants()->count());
        $this->assertSame(4, $event->occupiedSeatsByPeople());
    }

    /** Рост сверх лимита блокируется с названием мероприятия и дефицитом (п. 8.4 п. 3). */
    public function test_growth_beyond_limit_is_blocked(): void
    {
        // Лимит заполнен подтверждённой командой — любой рост блокируется.
        $event = Event::factory()->withLimit(5)->create();
        $team = $this->makeTeam(5);

        app(EventRegistrationService::class)->register($event, $team, $team->captain);

        $candidate = User::factory()->create();
        $joinRequest = TeamJoinRequest::factory()->forUser($candidate)->forTeam($team)->create();

        $this->actingAs($team->captain)
            ->post('/join-requests/'.$joinRequest->id.'/approve')
            ->assertSessionHas('error');

        $this->assertStringContainsString(
            $event->title,
            session('error'),
        );
        $this->assertSame(
            TeamJoinRequestStatus::Pending,
            $joinRequest->fresh()->status,
        );
        $this->assertSame(5, $team->activeMemberships()->count());
    }

    /** При закрытии регистрации лист истекает с уведомлением капитану (п. 8.3). */
    public function test_closing_registration_expires_waitlist(): void
    {
        Notification::fake();

        $event = Event::factory()->withLimit(10)->create();
        $service = app(EventRegistrationService::class);
        $team1 = $this->makeTeam(6);
        $team2 = $this->makeTeam(5);

        $service->register($event, $team1, $team1->captain);
        $service->joinWaitlist($event, $team2, $team2->captain);

        app(EventStatusService::class)->changeStatus(
            $event,
            EventStatus::RegistrationClosed,
            actor: null,
            isSystem: true,
        );

        $this->assertSame(
            RegistrationStatus::WaitlistExpired,
            $event->registrations()->where('team_id', $team2->id)->first()->status,
        );

        Notification::assertSentTo(
            $team2->captain,
            WaitlistExpired::class,
        );
    }
}
