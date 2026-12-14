<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Регистрация /register (п. 5.1) и тест 12.1 №1. */
class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_normalized_phone_and_lowercase_email(): void
    {
        $response = $this->post('/register', [
            'name' => 'Алима Сериккызы',
            'phone' => '+7 (701) 123-45-67',
            'email' => '  Alima@Example.COM ',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        $response->assertRedirect('/teams');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'alima@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('+77011234567', $user->phone);
    }

    public function test_registration_redirects_to_intended_url(): void
    {
        $response = $this->withSession(['url' => ['intended' => '/invite/some-token']])
            ->post('/register', [
                'name' => 'Алима Сериккызы',
                'phone' => '87011234567',
                'email' => 'alima@example.com',
                'password' => 'password1',
                'password_confirmation' => 'password1',
            ]);

        $response->assertRedirect('/invite/some-token');
    }

    public function test_registration_rejects_existing_email_in_different_case(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Другой Человек',
            'phone' => '+7 (702) 555-11-22',
            'email' => 'TAKEN@Example.com',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'email' => __('messages.email_taken'),
        ]);
        $this->assertGuest();
        $this->assertSame(1, User::query()->where('email', 'like', '%taken@example.com')->count());
    }

    public function test_registration_rejects_existing_phone_and_weak_password(): void
    {
        User::factory()->create(['phone' => '+77011234567']);

        $response = $this->post('/register', [
            'name' => 'Однословно',
            'phone' => '8 701 123 45 67',
            'email' => 'other@example.com',
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
        ]);

        $response->assertSessionHasErrors(['name', 'phone', 'password']);
        $this->assertGuest();
    }

    public function test_registration_requires_two_word_name(): void
    {
        $response = $this->post('/register', [
            'name' => 'Алима',
            'phone' => '+77011234567',
            'email' => 'alima@example.com',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertGuest();
    }
}
