@extends('layouts.app')

@section('title', 'Вход — EcoCity')

@section('content')
    <h1>Вход</h1>

    @if(session('error'))
        <p class="form-error" role="alert">{{ session('error') }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="form">
        @csrf

        <div class="form-field">
            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   aria-describedby="email-error" autocomplete="email">
            @error('email')<p id="email-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>

        <div class="form-field form-checkbox">
            <label>
                <input id="remember" name="remember" type="checkbox" value="1">
                Запомнить меня
            </label>
        </div>

        <button type="submit">Войти</button>
    </form>

    <p>Нет аккаунта? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
@endsection
