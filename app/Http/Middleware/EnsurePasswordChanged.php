<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пользователь, созданный из заявки волонтёра, обязан сменить временный пароль:
 * до смены любые страницы, кроме /profile/password и выхода,
 * перенаправляют на /profile/password (п. 5.2).
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->must_change_password
            && ! $request->routeIs('profile.password', 'profile.password.update', 'logout')) {
            return redirect()->route('profile.password');
        }

        return $next($request);
    }
}
