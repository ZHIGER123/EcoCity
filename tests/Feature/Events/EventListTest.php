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
 * Список мероприятий /events (п. 7.3): фильтры, сортировки,
 * подсчёт мест по людям, статус регистрации команды капитана.
 */
class EventListTest extends TestCase
{
    use RefreshDatabase;

    public function test_seats_are_counted_by_people_not_teams(): void
    {
        // Три команды: 5 + 7 = 12 занятых мест (п. 8.2).
        $event = Event::factory()->create(['max_participants' => 20]);

        foreach ([[5], [7]] as [$size]) {
            EventRegistration::create([
                'event_id' => $event->id,
                'team_id' => Team::factory()->create()->id,
                'status' => RegistrationStatus::Confirmed,
                'team_size' => $size,
            ]);
        }

        // Команда в листе ожидания места не занимает.
        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => Team::factory()->create()->id,
            'status' => RegistrationStatus::Waitlist,
            'team_size' => 8,
        ]);

        $html = $this->get('/events')->assertOk()->getContent();

        $this->assertStringContainsString('Занято 12', $html);
        $this->assertStringContainsString('свободно 8', $html);
    }

    public function test_captain_sees_own_team_registration_status_on_card(): void
    {
        $captain = User::factory()->create();
        $team = Team::factory()->create(['captain_id' => $captain->id]);

        $event = Event::factory()->create();
        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'status' => RegistrationStatus::Waitlist,
            'team_size' => 3,
        ]);

        $this->actingAs($captain)
            ->get('/events')
            ->assertOk()
            ->assertSee('Ваша команда: В листе ожидания');
    }

    public function test_filters_by_direction_status_period_and_search(): void
    {
        $direction = ActivityDirection::factory()->create();
        $other = ActivityDirection::factory()->create();

        Event::factory()->heldAt(now()->addDays(3))->create([
            'activity_direction_id' => $direction->id,
            'title' => 'Уборка парков в центре',
            'address' => 'парк Первого президента',
        ]);
        Event::factory()->status(EventStatus::Completed)->heldAt(now()->subDays(3))->create([
            'activity_direction_id' => $other->id,
            'title' => 'Озеленение дворов',
        ]);

        $this->get('/events?direction='.$direction->id)
            ->assertOk()
            ->assertSee('Уборка парков в центре')
            ->assertDontSee('Озеленение дворов');

        $this->get('/events?status='.EventStatus::Completed->value)
            ->assertOk()
            ->assertSee('Озеленение дворов')
            ->assertDontSee('Уборка парков в центре');

        $this->get('/events?from='.now()->addDays(1)->format('Y-m-d').'&to='.now()->addDays(5)->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Уборка парков в центре')
            ->assertDontSee('Озеленение дворов');

        $this->get('/events?search='.urlencode('первого президента'))
            ->assertOk()
            ->assertSee('Уборка парков в центре')
            ->assertDontSee('Озеленение дворов');
    }

    public function test_pagination_is_nine_per_page(): void
    {
        Event::factory()->count(11)->create();

        $events = $this->get('/events')->assertOk()->viewData('events');

        $this->assertSame(9, $events->count());
        $this->assertSame(11, $events->total());
    }

    public function test_upcoming_first_then_past_in_reverse_order(): void
    {
        Event::factory()->heldAt(now()->addDays(10))->create(['title' => 'Событие через десять дней']);
        Event::factory()->heldAt(now()->addDay())->create(['title' => 'Событие завтра']);
        Event::factory()->heldAt(now()->subDays(2))->create(['title' => 'Событие два дня назад']);
        Event::factory()->heldAt(now()->subDay())->create(['title' => 'Событие вчера']);

        $order = $this->get('/events')->viewData('events')->pluck('title')->all();

        $this->assertSame([
            'Событие завтра',
            'Событие через десять дней',
            'Событие вчера',
            'Событие два дня назад',
        ], $order);
    }

    public function test_free_places_filter_excludes_full_events(): void
    {
        $full = Event::factory()->create(['max_participants' => 10]);
        EventRegistration::create([
            'event_id' => $full->id,
            'team_id' => Team::factory()->create()->id,
            'status' => RegistrationStatus::Confirmed,
            'team_size' => 10,
        ]);
        $free = Event::factory()->create(['max_participants' => 20]);

        $events = $this->get('/events?free_places=1')->assertOk()->viewData('events');

        $this->assertTrue($events->pluck('id')->contains($free->id));
        $this->assertFalse($events->pluck('id')->contains($full->id));
    }
}
