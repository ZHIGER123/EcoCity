@extends('layouts.app')

@section('title', 'Редактирование профиля — EcoCity')

@section('content')
    <h1>Редактирование профиля</h1>

    <form method="POST" action="{{ route('profile.update') }}" class="form">
        @csrf

        <div class="form-field">
            <label for="name">Имя и фамилия</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                   aria-describedby="name-error">
            @error('name')<p id="name-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="phone">Номер телефона</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required
                   aria-describedby="phone-error">
            @error('phone')<p id="phone-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                   aria-describedby="email-error">
            @error('email')<p id="email-error" class="form-error">{{ $message }}</p>@enderror
        </div>

        <button type="submit">Сохранить</button>
    </form>

    <p><a href="{{ route('profile.show') }}">Назад в профиль</a></p>
@endsection
