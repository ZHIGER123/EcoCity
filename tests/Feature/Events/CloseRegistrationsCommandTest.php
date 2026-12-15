<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Notifications\WaitlistExpired;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Консольная команда events:close-registrations (п. 7.5):
 * идемпотентность, количество обработанных, пометка «Система».
 */
class CloseRegistrationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_closes_registration_and_marks_history_as_system(): void
    {
        Notification::fake();

        // Период регистрации истёк — команду закрывает планировщик.
        $expired = Event::factory()->status(EventStatus::RegistrationOpen)
            ->create(['registration_ends_at' => now()->subMinutes(5)]);

        // Ещё открытая — не трогается.
        $active = Event::factory()->status(EventStatus::RegistrationOpen)
            ->create(['registration_ends_at' => now()->addDay()]);

        $this->artisan('events:close-registrations')
            ->expectsOutputToContain('Обработано мероприятий: 1')
            ->assertSuccessful();

        $this->assertSame(EventStatus::RegistrationClosed, $expired->refresh()->status);
        $this->assertSame(EventStatus::RegistrationOpen, $active->refresh()->status);

        $history = $expired->statusHistory()->first();

        $this->assertNotNull($history);
        $this->assertTrue($history->is_system);
        $this->assertNull($history->changed_by);
        $this->assertDatabaseHas('audit_log', [
            'actor_id' => null,
            'actor_name' => 'Система',
            'action' => 'event_status_changed',
            'object_id' => $expired->id,
        ]);
    }

    public function test_command_is_idempotent(): void
    {
        $event = Event::factory()->status(EventStatus::RegistrationOpen)
            ->create(['registration_ends_at' => now()->subMinutes(5)]);

        $this->artisan('events:close-registrations')->assertSuccessful();
        $this->artisan('events:close-registrations')
            ->expectsOutputToContain('Обработано мероприятий: 0')
            ->assertSuccessful();

        $this->assertSame(EventStatus::RegistrationClosed, $event->refresh()->status);
        $this->assertSame(1, $event->statusHistory()->count(), 'Повторный запуск не добавляет записей в историю.');
    }

    public function test_closing_registration_expires_waitlist_and_notifies_captains(): void
    {
        Notification::fake();

        $event = Event::factory()->status(EventStatus::RegistrationOpen)
            ->create(['registration_ends_at' => now()->subMinutes(5)]);

        $waitlisted = Team::factory()->create();
        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $waitlisted->id,
            'status' => RegistrationStatus::Waitlist,
            'team_size' => 4,
            'waitlisted_at' => now()->subHour(),
        ]);

        $this->artisan('events:close-registrations')->assertSuccessful();

        $this->assertSame(RegistrationStatus::WaitlistExpired, $waitlisted->registrations()->first()->status);

        Notification::assertSentTo($waitlisted->captain, WaitlistExpired::class);
    }
}
