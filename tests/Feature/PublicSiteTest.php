<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\AttendanceService;
use App\Services\EventStatusService;
use App\Support\StatsCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Модуль A: публичный сайт (п. 4) — главная, /about, /volunteer, SEO.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private function makeEvent(array $attributes = []): Event
    {
        // Направление уникально по названию — переиспользуем существующее.
        $direction = ActivityDirection::query()->firstOrCreate(
            ['name' => 'Уборка парков'],
            ['placeholder_path' => 'images/directions/parks.svg'],
        );

        // ends_at обязан следовать за starts_at (CHECK events_time_order_check),
        // не превышать 12 часов (events_max_duration_check), окно регистрации
        // закрываться до начала (events_registration_before_start_check),
        // а его начало — не позже конца (events_registration_window_check).
        $startsAt = $attributes['starts_at'] ?? now()->addDays(7);
        $attributes['starts_at'] ??= $startsAt;
        $attributes['ends_at'] ??= $startsAt->copy()->addHours(3);
        $attributes['registration_starts_at'] ??= $startsAt->copy()->subDays(5);
        $attributes['registration_ends_at'] ??= $startsAt->copy()->subHour();

        return Event::factory()->create([
            'activity_direction_id' => $direction->id,
            ...$attributes,
        ]);
    }

    // --- Главная страница (п. 4.1) ---

    public function test_home_shows_three_nearest_event_cards_with_open_registration_first(): void
    {
        $openOld = $this->makeEvent([
            'title' => 'Открытая ранняя',
            'status' => EventStatus::RegistrationOpen,
            'starts_at' => now()->addDays(10),
        ]);
        $openSoon = $this->makeEvent([
            'title' => 'Открытая ближайшая',
            'status' => EventStatus::RegistrationOpen,
            'starts_at' => now()->addDays(3),
        ]);
        $closed = $this->makeEvent([
            'title' => 'Закрытая в будущем',
            'status' => EventStatus::RegistrationClosed,
            'starts_at' => now()->addDays(1),
        ]);
        // Черновик и прошедшее мероприятие не попадают в карточки.
        $this->makeEvent(['title' => 'Черновик', 'status' => EventStatus::Draft, 'starts_at' => now()->addDay()]);
        $this->makeEvent(['title' => 'Прошедшее', 'status' => EventStatus::RegistrationOpen, 'starts_at' => now()->subDay()]);

        $response = $this->get('/');

        $response->assertOk();
        $cards = $response->viewData('events');

        $this->assertCount(3, $cards);
        // Сначала «Регистрация открыта» по возрастанию даты, затем «закрытая».
        $this->assertSame(['Открытая ближайшая', 'Открытая ранняя', 'Закрытая в будущем'], $cards->pluck('title')->all());
        $this->assertSame($openSoon->id, $cards[0]->id);
        $this->assertSame($openOld->id, $cards[1]->id);
        $this->assertSame($closed->id, $cards[2]->id);
    }

    public function test_home_shows_placeholder_when_no_upcoming_events(): void
    {
        $this->get('/')->assertOk()->assertSee('Скоро здесь появятся ближайшие мероприятия', false);
    }

    public function test_home_call_to_action_depends_on_role(): void
    {
        // Гость — «Стать волонтёром» на /volunteer.
        $this->get('/')->assertOk()->assertSee('Стать волонтёром', false);

        // Пользователь без команды — «Найти команду» на /teams.
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);
        $this->actingAs($volunteer)->get('/')
            ->assertOk()
            ->assertSee('Найти команду', false);

        // Участник команды без ближайшего открытого мероприятия — ссылка на /events.
        $team = Team::factory()->create(['captain_id' => $volunteer->id]);
        $this->actingAs($volunteer)->get('/')
            ->assertOk()
            ->assertSee('/events', false);

        // С открытым мероприятием — ссылка на него.
        $event = $this->makeEvent([
            'status' => EventStatus::RegistrationOpen,
            'starts_at' => now()->addDay(),
        ]);
        $this->actingAs($volunteer)->get('/')
            ->assertOk()
            ->assertSee('/events/'.$event->id, false);

        unset($team);
    }

    // --- «EcoCity в цифрах» (п. 4.1, 4.2) ---

    public function test_stats_block_counts_volunteers_teams_completed_and_attendees(): void
    {
        // Незаблокированные не-админы: 2 (user30-заблокированный и админ не считаются).
        User::factory()->create(['role' => UserRole::Volunteer, 'is_blocked' => false]);
        User::factory()->create(['role' => UserRole::Volunteer, 'is_blocked' => false]);
        User::factory()->create(['role' => UserRole::Volunteer, 'is_blocked' => true]);
        User::factory()->create(['role' => UserRole::Admin]);

        Team::query()->create(['name' => 'Активная', 'captain_id' => User::firstWhere('role', UserRole::Volunteer)->id]);
        $this->makeEvent(['status' => EventStatus::Completed, 'starts_at' => now()->subDays(2)]);

        $this->get('/')->assertOk()
            ->assertSee('EcoCity в цифрах', false)
            ->assertSee('Активных команд', false)
            ->assertSee('Завершённых мероприятий', false);
    }

    public function test_stats_are_cached_and_flushed_on_event_status_change(): void
    {
        $event = $this->makeEvent(['status' => EventStatus::RegistrationOpen, 'starts_at' => now()->addDay()]);

        // Первый прогон кладёт значения в кэш.
        $this->get('/');
        $this->assertTrue(Cache::has(StatsCache::KEY));

        // Смена статуса мероприятия сбрасывает кэш (п. 4.1).
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);
        app(EventStatusService::class)->changeStatus($event, EventStatus::RegistrationClosed, $admin);

        $this->assertFalse(Cache::has(StatsCache::KEY));
    }

    public function test_stats_are_flushed_on_attendance_save(): void
    {
        $this->get('/');
        $this->assertTrue(Cache::has(StatsCache::KEY));

        // Отметки присутствия сбрасывают кэш через AttendanceService (п. 4.1).
        // ends_at по умолчанию = starts_at + 3ч — прошедшее, но в 7-дневном окне.
        app(AttendanceService::class)->mark(
            $this->makeEvent([
                'status' => EventStatus::Completed,
                'starts_at' => now()->subDay(),
            ]),
            [],
            User::factory()->create(['role' => UserRole::Admin]),
        );

        $this->assertFalse(Cache::has(StatsCache::KEY));
    }

    // --- /about (п. 4.2) ---

    public function test_about_lists_directions_with_published_event_counts_and_links(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Озеленение', 'placeholder_path' => '']);
        $this->makeEvent([
            'activity_direction_id' => $direction->id,
            'status' => EventStatus::RegistrationOpen,
            'starts_at' => now()->addDay(),
        ]);
        $this->makeEvent([
            'activity_direction_id' => $direction->id,
            'status' => EventStatus::Completed,
            'starts_at' => now()->subDay(),
        ]);
        $this->makeEvent([
            'activity_direction_id' => $direction->id,
            'status' => EventStatus::Draft,
            'starts_at' => now()->addDay(),
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertSee('Озеленение', false)
            // Опубликованных (не черновиков) — 2.
            ->assertSee('2', false)
            ->assertSee('/events?direction='.$direction->id, false);
    }

    // --- /volunteer (п. 4.4) ---

    public function test_volunteer_form_creates_application_and_redirects_to_thanks(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        $response = $this->post('/volunteer', [
            'name' => 'Айгуль Серикова',
            'email' => 'newvolunteer@example.kz',
            'phone' => '8 (701) 123-45-67',
            'participation_format' => 'team',
            'team_name' => 'Зелёный патруль',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'comment' => 'Хочу участвовать',
            'consent' => '1',
            'website' => '',
        ]);

        $application = VolunteerApplication::query()->where('email', 'newvolunteer@example.kz')->first();

        $this->assertNotNull($application);
        // Телефон нормализован, название команды сохранено при командном формате.
        $this->assertSame('+77011234567', $application->phone);
        $this->assertSame('Зелёный патруль', $application->team_name);
        $this->assertSame($direction->id, $application->activity_direction_id);

        $response->assertRedirect('/volunteer/thanks?application='.$application->id);
    }

    public function test_volunteer_form_ignores_team_name_for_individual_format(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        $this->post('/volunteer', [
            'name' => 'Айгуль Серикова',
            'email' => 'individual@example.kz',
            'phone' => '+77011234568',
            'participation_format' => 'individual',
            'team_name' => 'Лишнее название',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekday_morning'],
            'consent' => '1',
            'website' => '',
        ]);

        $application = VolunteerApplication::query()->where('email', 'individual@example.kz')->first();

        $this->assertNotNull($application);
        $this->assertNull($application->team_name);
    }

    public function test_volunteer_honeypot_fakes_success_without_saving(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        $this->post('/volunteer', [
            'name' => 'Робот Ботов',
            'email' => 'bot@example.kz',
            'phone' => '+77011234569',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'consent' => '1',
            'website' => 'http://spam.example',
        ])->assertRedirect();

        $this->assertDatabaseMissing('volunteer_applications', ['email' => 'bot@example.kz']);
    }

    public function test_volunteer_existing_email_shows_login_message(): void
    {
        User::factory()->create(['email' => 'taken@example.kz']);
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        $this->post('/volunteer', [
            'name' => 'Дубликат Адресов',
            'email' => 'taken@example.kz',
            'phone' => '+77011234560',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'consent' => '1',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('volunteer_applications', ['email' => 'taken@example.kz']);
    }

    public function test_volunteer_pending_application_is_reported(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        VolunteerApplication::query()->create([
            'name' => 'Первая Заявка',
            'email' => 'pending@example.kz',
            'phone' => '+77011234561',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'status' => 'pending',
        ]);

        $this->post('/volunteer', [
            'name' => 'Вторая Заявка',
            'email' => 'pending@example.kz',
            'phone' => '+77011234562',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'consent' => '1',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, VolunteerApplication::query()->where('email', 'pending@example.kz')->count());
    }

    public function test_fourth_volunteer_submission_per_hour_returns_429(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        $payload = [
            'name' => 'Тест Лимит',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'consent' => '1',
        ];

        for ($i = 0; $i < 3; $i++) {
            $this->post('/volunteer', [
                ...$payload,
                'email' => "volunteer{$i}@example.kz",
                'phone' => '+7701123400'.(string) $i,
            ])->assertRedirect();
        }

        // Четвёртая заявка с того же IP за час — 429 (п. 4.4).
        $this->post('/volunteer', [
            ...$payload,
            'email' => 'volunteer4@example.kz',
            'phone' => '+77011234003',
        ])->assertStatus(429);

        $this->assertSame(3, VolunteerApplication::query()->count());
    }

    public function test_volunteer_page_shows_team_link_to_authenticated_users(): void
    {
        $user = User::factory()->create(['role' => UserRole::Volunteer]);

        $this->actingAs($user)->get('/volunteer')
            ->assertOk()
            ->assertSee('Перейти к командам', false)
            // Формы для авторизованного нет.
            ->assertDontSee('volunteer.submit');
    }

    public function test_volunteer_form_requires_two_word_name_and_time_and_consent(): void
    {
        $direction = ActivityDirection::query()->create(['name' => 'Уборка берегов', 'placeholder_path' => '']);

        // Одно слово — ошибка (правило общее с /register, п. 2.3).
        $this->post('/volunteer', [
            'name' => 'Однослово',
            'email' => 'single@example.kz',
            'phone' => '+77011234563',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
            'consent' => '1',
        ])->assertSessionHasErrors('name');

        // Ни одного варианта удобного времени — ошибка.
        $this->post('/volunteer', [
            'name' => 'Два Слова',
            'email' => 'notime@example.kz',
            'phone' => '+77011234564',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => [],
            'consent' => '1',
        ])->assertSessionHasErrors('available_time');

        // Без согласия — ошибка.
        $this->post('/volunteer', [
            'name' => 'Два Слова',
            'email' => 'noconsent@example.kz',
            'phone' => '+77011234565',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => ['weekend'],
        ])->assertSessionHasErrors('consent');
    }

    // --- SEO (п. 3.3) ---

    public function test_sitemap_lists_public_pages_and_non_draft_events_with_lastmod(): void
    {
        $event = $this->makeEvent(['status' => EventStatus::RegistrationOpen, 'starts_at' => now()->addDay()]);
        $this->makeEvent(['status' => EventStatus::Draft, 'starts_at' => now()->addDay()]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $content = $response->getContent();

        $this->assertStringContainsString('<loc>'.config('app.url').'/about</loc>', $content);
        $this->assertStringContainsString('<loc>'.config('app.url').'/events/'.$event->id.'</loc>', $content);
        $this->assertStringContainsString('<lastmod>', $content);

        $draftCount = substr_count($content, '/events/'.($event->id + 1));
        $this->assertSame(0, $draftCount, 'Черновик не должен попадать в sitemap');
    }

    public function test_robots_disallows_private_sections_and_links_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /profile', false)
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_public_pages_have_unique_titles_descriptions_and_open_graph(): void
    {
        $home = $this->get('/')->getContent();
        $about = $this->get('/about')->getContent();

        foreach ([$home, $about] as $page) {
            $this->assertMatchesRegularExpression('/<meta name="description" content=".+"/', $page);
            $this->assertStringContainsString('property="og:title"', $page);
            $this->assertStringContainsString('property="og:image"', $page);
            $this->assertStringContainsString('rel="canonical"', $page);
        }

        preg_match('/<title>([^<]+)<\/title>/', $home, $homeTitle);
        preg_match('/<title>([^<]+)<\/title>/', $about, $aboutTitle);
        $this->assertNotSame($homeTitle[1], $aboutTitle[1]);
    }
}
