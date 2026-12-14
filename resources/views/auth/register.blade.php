@extends('layouts.app')

@section('title', 'Регистрация — EcoCity')

@section('content')
    <h1>Регистрация</h1>

    <form method="POST" action="{{ route('register.store') }}" class="form">
        @csrf

        <div class="form-field">
            <label for="name">Имя и фамилия</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required
                   aria-describedby="name-error" autocomplete="name">
            @error('name')<p id="name-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="phone">Номер телефона</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required
                   aria-describedby="phone-error" placeholder="+7 (701) 123-45-67" autocomplete="tel">
            @error('phone')<p id="phone-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   aria-describedby="email-error" autocomplete="email">
            @error('email')<p id="email-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required minlength="8"
                   aria-describedby="password-error" autocomplete="new-password">
            <p class="form-hint">Минимум 8 символов, буквы и цифры.</p>
            @error('password')<p id="password-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="password_confirmation">Подтверждение пароля</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password">
        </div>

        <button type="submit">Зарегистрироваться</button>
    </form>

    <p>Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p>
@endsection
