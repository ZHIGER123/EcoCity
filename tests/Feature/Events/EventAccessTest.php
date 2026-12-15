<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Доступ к мероприятиям (п. 7.3, 7.5, 7.6): черновик — 404 для не-админов,
 * создание/смена статуса — 403 для волонтёров.
 */
class EventAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_volunteer_gets_403_on_events_new(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/events/new')->assertForbidden();
    }

    public function test_volunteer_gets_403_on_status_change(): void
    {
        $event = Event::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post("/events/{$event->id}/status", ['status' => EventStatus::RegistrationClosed->value])
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_on_status_change(): void
    {
        // Гостя аутентификация отправляет на вход; 403 — для волонтёра.
        $event = Event::factory()->create();

        $this->post("/events/{$event->id}/status", ['status' => EventStatus::RegistrationClosed->value])
            ->assertRedirect('/login');
    }

    public function test_draft_is_404_for_guest_and_volunteer_but_visible_to_admin(): void
    {
        $event = Event::factory()->status(EventStatus::Draft)->create();

        $this->get("/events/{$event->id}")->assertNotFound();

        $user = User::factory()->create();
        $this->actingAs($user)->get("/events/{$event->id}")->assertNotFound();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get("/events/{$event->id}")->assertOk()->assertSee($event->title);
    }

    public function test_draft_is_hidden_from_list_but_admin_sees_it(): void
    {
        Event::factory()->status(EventStatus::Draft)->create(['title' => 'Секретный черновик']);
        Event::factory()->create(['title' => 'Уборка набережной в парке Победы']);

        $this->get('/events')->assertOk()->assertSee('Уборка набережной в парке Победы')->assertDontSee('Секретный черновик');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/events')->assertOk()->assertSee('Секретный черновик');
    }

    public function test_volunteer_gets_403_on_edit(): void
    {
        $event = Event::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get("/events/{$event->id}/edit")->assertForbidden();
    }
}
