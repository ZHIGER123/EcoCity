<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        // Возврат на страницу приглашения после входа (п. 6.6).
        if (is_string($redirect = request()->query('redirect')) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            request()->session()->put('url.intended', $redirect);
        }

        return view('auth.login');
    }

    /**
     * Вход по email и паролю с «Запомнить меня» (п. 5.2).
     * Ограничение попыток — по паре «email + IP» (config/ecocity.php).
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.mb_strtolower(trim($credentials['email'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('ecocity.login_max_attempts'))) {
            throw ValidationException::withMessages([
                'email' => __('messages.too_many_login_attempts', [
                    'seconds' => (int) ceil(RateLimiter::availableIn($key)),
                ]),
            ]);
        }

        if (! Auth::attempt(['email' => mb_strtolower(trim($credentials['email']))] + ['password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            // Неудачная попытка входа — в журнал аудита (п. 9.3).
            app(AuditLogger::class)->log(null, 'login_failed', 'user', null, null, [
                'email' => mb_strtolower(trim($credentials['email'])),
            ]);

            throw ValidationException::withMessages([
                'email' => __('messages.invalid_credentials'),
            ]);
        }

        // Заблокированный аккаунт не пускается (п. 5.2, сообщение — Приложение Б).
        if (Auth::user()->is_blocked) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('messages.user_blocked'),
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended('/teams');
    }
}
