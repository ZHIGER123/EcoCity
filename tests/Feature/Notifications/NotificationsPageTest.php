<?php

namespace Tests\Feature\Notifications;

use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\JoinRequestApproved;
use App\Services\VolunteerApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Уведомления в интерфейсе (п. 9.1): счётчик в шапке, страница /notifications
 * с пагинацией, отметка одного и всех (POST), чужое уведомление — 404.
 */
class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** Отправить пользователю N уведомлений в БД (канал database). */
    private function notifyUser(User $user, int $count): void
    {
        // Одна команда: captain_id уникален, несколько команд не нужны.
        $team = Team::factory()->create(['captain_id' => $user->id]);

        for ($i = 0; $i < $count; $i++) {
            $user->notify(new JoinRequestApproved($team));
        }
    }

    public function test_header_shows_unread_counter(): void
    {
        $this->notifyUser($this->user, 2);

        $response = $this->actingAs($this->user)->get('/profile');
        $response->assertOk();

        // Счётчик непрочитанных выводится в шапке.
        $response->assertSee('data-counter="unread-notifications"', false);
        $response->assertSee('>2<', false);
    }

    public function test_notifications_page_lists_and_paginates(): void
    {
        $this->notifyUser($this->user, 20);

        $first = $this->actingAs($this->user)->get('/notifications');
        $first->assertOk();
        $first->assertSee('page=2', false);

        $second = $this->get('/notifications?page=2');
        $second->assertOk();
    }

    public function test_mark_one_and_mark_all_read_via_post(): void
    {
        $this->notifyUser($this->user, 3);

        $notification = $this->user->unreadNotifications->first();

        // Отметка одного.
        $this->actingAs($this->user)
            ->post("/notifications/{$notification->id}/read")
            ->assertRedirect('/notifications');

        $this->assertSame(2, $this->user->fresh()->unreadNotifications()->count());

        // Отметка всех.
        $this->post('/notifications/read-all')->assertRedirect('/notifications');

        $this->assertSame(0, $this->user->fresh()->unreadNotifications()->count());
    }

    public function test_foreign_notification_returns_404(): void
    {
        $this->notifyUser($this->user, 1);

        $other = User::factory()->create();
        $notification = $this->user->unreadNotifications->first();

        $this->actingAs($other)
            ->post("/notifications/{$notification->id}/read")
            ->assertNotFound();

        // Уведомление осталось непрочитанным у владельца.
        $this->assertSame(1, $this->user->fresh()->unreadNotifications()->count());
    }

    public function test_notifications_require_authentication(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
        $this->post('/notifications/read-all')->assertRedirect('/login');
    }

    public function test_new_volunteer_application_notifies_all_admins(): void
    {
        $admins = User::factory()->count(2)->create(['role' => UserRole::Admin]);
        $direction = ActivityDirection::factory()->create();

        $application = new VolunteerApplication([
            'name' => 'Иван Иванов',
            'email' => 'volunteer@example.com',
            'phone' => '+77011234567',
            'participation_format' => 'individual',
            'activity_direction_id' => $direction->id,
            'available_time' => json_encode(['evening']),
            'comment' => 'Хочу участвовать',
            'status' => 'pending',
        ]);

        app(VolunteerApplicationService::class)->submit($application);

        $admins->each(fn (User $admin) => $this->assertSame(
            1,
            $admin->fresh()->unreadNotifications()->count(),
        ));
    }
}
