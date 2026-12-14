@extends('layouts.app')

@section('title', 'Смена пароля — EcoCity')

@section('content')
    <h1>Смена пароля</h1>

    <form method="POST" action="{{ route('profile.password.update') }}" class="form">
        @csrf

        <div class="form-field">
            <label for="current_password">Текущий пароль</label>
            <input id="current_password" name="current_password" type="password" required
                   aria-describedby="current-password-error" autocomplete="current-password">
            @error('current_password')<p id="current-password-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="password">Новый пароль</label>
            <input id="password" name="password" type="password" required minlength="8"
                   aria-describedby="password-error" autocomplete="new-password">
            <p class="form-hint">Минимум 8 символов, буквы и цифры.</p>
            @error('password')<p id="password-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="password_confirmation">Подтверждение нового пароля</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password">
        </div>

        <button type="submit">Сменить пароль</button>
    </form>

    <p>После смены пароля все другие сессии будут завершены.</p>
@endsection
