<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Создание и редактирование мероприятий (п. 7.6): ограничения
 * по статусам и оптимистическая блокировка через version.
 */
class EventAdminEditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->event = Event::factory()->status(EventStatus::RegistrationOpen)->create();
    }

    /** Данные формы с актуальным version — можно переопределять частично. */
    private function formData(Event $event, array $overrides = []): array
    {
        $data = [
            'title' => $event->title,
            'activity_direction_id' => $event->activity_direction_id,
            'description' => $event->description,
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
            'address' => $event->address,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => $event->registration_starts_at->format('Y-m-d\TH:i'),
            'registration_ends_at' => $event->registration_ends_at->format('Y-m-d\TH:i'),
            'version' => $event->version,
        ];

        return [...$data, ...$overrides];
    }

    public function test_optimistic_lock_rejects_stale_version(): void
    {
        // Между открытием формы и отправкой запись уже изменили другим админом:
        // версия записи выросла, форма всё ещё отправляет старую.
        $staleVersion = $this->event->version;
        $this->event->update(['address' => 'Обновлённый адрес, 5', 'version' => $staleVersion + 1]);
        $this->event->refresh();

        $this->actingAs($this->admin)
            ->from('/events/'.$this->event->id.'/edit')
            ->post('/events/'.$this->event->id.'/edit', $this->formData($this->event, [
                'version' => $staleVersion,
                'title' => 'Попытка сохранить устаревшую версию',
            ]))
            ->assertRedirect('/events/'.$this->event->id.'/edit')
            ->assertInvalid(['version' => __('messages.optimistic_lock')]);

        $this->assertNotSame('Попытка сохранить устаревшую версию', $this->event->refresh()->title);
    }

    public function test_cannot_change_dates_or_limit_after_registration_closed(): void
    {
        $this->event->update(['status' => EventStatus::RegistrationClosed]);

        $response = $this->actingAs($this->admin)
            ->post('/events/'.$this->event->id.'/edit', $this->formData($this->event, [
                'starts_at' => now()->addDays(20)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDays(20)->addHours(3)->format('Y-m-d\TH:i'),
            ]))
            ->assertInvalid('starts_at');
        $this->event->refresh();
        $this->assertSame(EventStatus::RegistrationClosed, $this->event->status);
    }

    public function test_cannot_reduce_limit_below_taken_seats(): void
    {
        $team = Team::factory()->create();
        EventRegistration::create([
            'event_id' => $this->event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Confirmed,
            'team_size' => 12,
        ]);

        $this->actingAs($this->admin)
            ->post('/events/'.$this->event->id.'/edit', $this->formData($this->event, [
                'max_participants' => 10,
            ]))
            ->assertInvalid('max_participants');

        // Лимит остался прежним (заводится 100 в фабрике).
        $this->assertSame(100, $this->event->refresh()->max_participants);
    }

    public function test_admin_can_create_event_in_draft(): void
    {
        $direction = ActivityDirection::factory()->create();

        $this->actingAs($this->admin)->post('/events/new', [
            'title' => 'Уборка берега озера',
            'activity_direction_id' => $direction->id,
            'description' => str_repeat('Описание нового мероприятия. ', 3),
            'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(10)->addHours(3)->format('Y-m-d\TH:i'),
            'address' => 'ул. Академика Сатыбалдиева, 1',
            'max_participants' => 50,
            'registration_starts_at' => now()->format('Y-m-d\TH:i'),
            'registration_ends_at' => now()->addDays(8)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('events.show', Event::query()->latest('id')->first()));

        $event = Event::query()->latest('id')->first();

        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame(1, $event->version);
        $this->assertDatabaseHas('audit_log', ['action' => 'event_created', 'object_id' => $event->id]);
    }

    public function test_guest_cannot_create_event(): void
    {
        $this->get('/events/new')->assertRedirect('/login');
        $this->post('/events/new')->assertRedirect('/login');
    }
}
