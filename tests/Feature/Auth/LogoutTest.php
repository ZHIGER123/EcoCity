<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Выход: POST /logout работает, GET даёт 405 (п. 3.2). */
class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_logout_returns_405(): void
    {
        $this->get('/logout')->assertStatus(405);
    }

    public function test_post_logout_ends_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout');

        $this->assertGuest();
    }

    public function test_logout_requires_authentication(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }
}
