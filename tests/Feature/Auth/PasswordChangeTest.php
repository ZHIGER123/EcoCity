<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** must_change_password и смена пароля (п. 5.2, 5.3). */
class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_must_change_password_redirects_any_page_to_password_form(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'temp-password-1']);

        $this->actingAs($user);

        foreach (['/profile', '/profile/edit'] as $url) {
            $response = $this->get($url);
            $response->assertRedirect(route('profile.password'));
        }

        // Страница смены пароля и выход доступны.
        $this->get(route('profile.password'))->assertOk();
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'temp-password-1']);

        $response = $this->actingAs($user)->from(route('profile.password'))->post(route('profile.password.update'), [
            'current_password' => 'wrong-password-1',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ]);

        $response->assertRedirect(route('profile.password'));
        $response->assertSessionHasErrors('current_password');

        $this->assertTrue((bool) $user->fresh()->must_change_password);
    }

    public function test_password_change_ends_other_sessions(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'temp-password-1']);

        // Другая активная сессия этого же пользователя (например, второй браузер).
        DB::table('sessions')->insert([
            'id' => 'other-session-id-0000000000000000000000000000',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(''),
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.update'), [
            'current_password' => 'temp-password-1',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ]);

        $response->assertRedirect(route('profile.show'));

        $fresh = $user->fresh();
        $this->assertFalse($fresh->must_change_password);
        // Новый пароль действительно работает.
        $this->assertTrue(Hash::check('new-password-1', $fresh->password));
        $this->assertNull(DB::table('sessions')->where('id', 'other-session-id-0000000000000000000000000000')->first());
    }
}
