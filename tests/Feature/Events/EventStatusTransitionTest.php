<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\Team;
use App\Models\User;
use App\Notifications\EventCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Переходы статусов (п. 7.5): недопустимые блокируются на сервере
 * с сообщением Приложения Б, даже в обход интерфейса.
 */
class EventStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{0: EventStatus, 1: EventStatus}> */
    public static function invalidTransitions(): iterable
    {
        $statuses = EventStatus::cases();

        foreach ($statuses as $from) {
            foreach ($statuses as $to) {
                if ($from === $to || $from->canTransitionTo($to)) {
                    continue;
                }

                yield "{$from->value} -> {$to->value}" => [$from, $to];
            }
        }
    }

    /** Все недопустимые переходы (data provider) — с сообщением Приложения Б. */
    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_blocked_with_appendix_b_message(EventStatus $from, EventStatus $to): void
    {
        // Для статуса «Отменено» CHECK БД требует причину (п. 7.1).
        $event = $from === EventStatus::Cancelled
            ? Event::factory()->cancelled()->create()
            : Event::factory()->status($from)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", ['status' => $to->value])
            ->assertInvalid('status');

        $event->refresh();

        $this->assertSame($from, $event->status, 'Статус не должен измениться при недопустимом переходе.');
        $this->assertSame(0, $event->statusHistory()->count());
    }

    public function test_invalid_transition_message_is_verbatim(): void
    {
        $event = Event::factory()->status(EventStatus::Completed)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/events/'.$event->id)
            ->post("/events/{$event->id}/status", ['status' => EventStatus::Cancelled->value])
            ->assertRedirect('/events/'.$event->id)
            ->assertInvalid(['status' => __('messages.invalid_status_transition', [
                'from' => 'Завершено',
                'to' => 'Отменено',
            ])]);
    }

    public function test_completed_before_end_time_is_rejected(): void
    {
        // Мероприятие ещё не закончилось.
        $event = Event::factory()->status(EventStatus::RegistrationClosed)
            ->heldAt(now()->addDay())->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", ['status' => EventStatus::Completed->value])
            ->assertInvalid('status');

        $this->assertSame(EventStatus::RegistrationClosed, $event->refresh()->status);
    }

    public function test_return_to_draft_is_blocked_when_any_registration_exists(): void
    {
        $event = Event::factory()->status(EventStatus::RegistrationOpen)->create();
        $team = Team::factory()->create();
        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::CancelledByTeam,
            'team_size' => 3,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", ['status' => EventStatus::Draft->value])
            ->assertInvalid('status');

        $this->assertSame(EventStatus::RegistrationOpen, $event->refresh()->status);
    }

    public function test_valid_transition_writes_history_and_audit(): void
    {
        $event = Event::factory()->status(EventStatus::Draft)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", [
                'status' => EventStatus::RegistrationOpen->value,
                'comment' => 'Открываем набор',
            ])
            ->assertRedirect(route('events.show', $event));

        $event->refresh();

        $this->assertSame(EventStatus::RegistrationOpen, $event->status);

        $history = EventStatusHistory::query()->where('event_id', $event->id)->first();

        $this->assertNotNull($history);
        $this->assertSame(EventStatus::Draft, $history->from_status);
        $this->assertSame(EventStatus::RegistrationOpen, $history->to_status);
        $this->assertTrue($admin->is($history->changer));
        $this->assertFalse($history->is_system);

        $this->assertDatabaseHas('audit_log', [
            'actor_id' => $admin->id,
            'action' => 'event_status_changed',
            'object_type' => 'event',
            'object_id' => $event->id,
        ]);
    }

    public function test_cancelling_requires_reason_of_ten_chars(): void
    {
        $event = Event::factory()->status(EventStatus::RegistrationOpen)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", [
                'status' => EventStatus::Cancelled->value,
                'cancel_reason' => 'коротко',
            ])
            ->assertInvalid('cancel_reason');

        // Корректная причина — переход проходит.
        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", [
                'status' => EventStatus::Cancelled->value,
                'cancel_reason' => 'Плохие погодные условия в районе проведения',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertSame(EventStatus::Cancelled, $event->refresh()->status);
    }

    public function test_cancelling_notifies_participants_of_active_registrations(): void
    {
        Notification::fake();

        $event = Event::factory()->status(EventStatus::RegistrationOpen)->create();
        $team = Team::factory()->create();
        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Confirmed,
            'team_size' => 3,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", [
                'status' => EventStatus::Cancelled->value,
                'cancel_reason' => 'Плохие погодные условия в районе проведения',
            ])
            ->assertRedirect(route('events.show', $event));

        $registration = $event->registrations()->first();
        $this->assertSame(RegistrationStatus::CancelledByEvent, $registration->refresh()->status);

        Notification::assertSentTo(
            $team->captain,
            EventCancelled::class,
        );
    }

    /** П. 12.1 №18: отмена меняет статус всех регистраций, письма ставятся в очередь. */
    public function test_cancellation_updates_registrations_and_queues_mail(): void
    {
        Queue::fake();

        $event = Event::factory()->status(EventStatus::RegistrationOpen)->create();
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        foreach ([$teamA, $teamB] as $team) {
            EventRegistration::create([
                'event_id' => $event->id,
                'team_id' => $team->id,
                'status' => RegistrationStatus::Confirmed,
                'team_size' => 2,
            ]);
        }

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post("/events/{$event->id}/status", [
                'status' => EventStatus::Cancelled->value,
                'cancel_reason' => 'Плохие погодные условия в районе проведения',
            ])
            ->assertRedirect(route('events.show', $event));

        $event->registrations()->get()->each(
            fn (EventRegistration $registration) => $this->assertSame(
                RegistrationStatus::CancelledByEvent,
                $registration->refresh()->status,
            ),
        );

        // Письмо об отмене ставится в очередь каждому участнику (п. 9.2,
        // QUEUE_CONNECTION=database) — по одному на капитана каждой команды.
        Queue::assertPushed(SendQueuedMailable::class, 2);
        Queue::assertPushed(
            SendQueuedMailable::class,
            fn (SendQueuedMailable $job): bool => $job->mailable instanceof EventCancelledMail,
        );
    }
}
