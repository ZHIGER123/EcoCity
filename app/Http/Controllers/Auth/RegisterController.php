<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        // Возврат на страницу приглашения после регистрации (п. 6.6):
        // локальный путь из ?redirect= запоминается как intended.
        if (is_string($redirect = request()->query('redirect')) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            request()->session()->put('url.intended', $redirect);
        }

        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => $request->validated('password'),
        ]);

        event(new Registered($user));

        // Автоматический вход и возврат на исходно запрошенный URL (п. 5.1).
        Auth::login($user, remember: true);

        return redirect()->intended('/teams');
    }
}
