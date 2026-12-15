<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidTransitions')]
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
        $team = \App\Models\Team::factory()->create();
        \App\Models\EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => \App\Enums\RegistrationStatus::CancelledByTeam,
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
        \Illuminate\Support\Facades\Notification::fake();

        $event = Event::factory()->status(EventStatus::RegistrationOpen)->create();
        $team = \App\Models\Team::factory()->create();
        \App\Models\EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => \App\Enums\RegistrationStatus::Confirmed,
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
        $this->assertSame(\App\Enums\RegistrationStatus::CancelledByEvent, $registration->refresh()->status);

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $team->captain,
            \App\Notifications\EventCancelled::class,
        );
    }
}
