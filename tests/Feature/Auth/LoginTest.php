<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Вход /login, блокировка попыток и заблокированный аккаунт (п. 5.2). */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_succeeds_with_remember_me(): void
    {
        $user = User::factory()->create(['password' => 'password1']);

        $response = $this->post('/login', [
            'email' => '  '.$user->email.' ',
            'password' => 'password1',
            'remember' => '1',
        ]);

        $response->assertRedirect('/teams');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'password1']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password-1',
        ]);

        $response->assertSessionHasErrors([
            'email' => __('messages.invalid_credentials'),
        ]);
        $this->assertGuest();
    }

    public function test_login_locks_out_after_max_attempts_with_countdown(): void
    {
        $user = User::factory()->create(['password' => 'password1']);
        $maxAttempts = (int) config('ecocity.login_max_attempts');

        for ($i = 0; $i < $maxAttempts; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password-1',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        // Сообщение содержит отсчёт: «Слишком много попыток входа. Повторите через N сек.»
        $error = session('errors')->get('email')[0];
        $this->assertMatchesRegularExpression('/Слишком много попыток входа\. Повторите через \d+ сек\./u', $error);
        $seconds = RateLimiter::availableIn('login:'.$user->email.'|127.0.0.1');
        $this->assertGreaterThan(0, $seconds);
        $this->assertLessThanOrEqual(60, $seconds);
    }

    public function test_blocked_user_cannot_login(): void
    {
        $user = User::factory()->blocked()->create(['password' => 'password1']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password1',
        ]);

        $response->assertSessionHasErrors([
            'email' => __('messages.user_blocked'),
        ]);
        $this->assertGuest();
    }

    public function test_blocked_during_session_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['password' => 'password1']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password1',
        ]);
        $this->assertAuthenticatedAs($user);

        // Блокировка происходит вне текущей сессии (админом).
        $user->forceFill(['is_blocked' => true, 'block_reason' => 'Нарушение правил сообщества'])->save();

        // Новый HTTP-запрос загружает пользователя из БД заново.
        $this->app['auth']->forgetGuards();

        $response = $this->get('/profile');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
