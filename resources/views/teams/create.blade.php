@extends('layouts.app')

@section('title', 'Новая команда — EcoCity')

@section('content')
    <h1>Новая команда</h1>

    @if(session('error'))
        <p class="form-error">{{ session('error') }}</p>
    @endif

    <form method="POST" action="{{ route('teams.store') }}" class="form">
        @csrf

        <div class="form-field">
            <label for="name">Название</label>
            <input id="name" name="name" type="text" required minlength="3" maxlength="50"
                   value="{{ old('name') }}" aria-describedby="name-hint">
            <small class="form-hint" id="name-hint">От 3 до 50 символов; название должно быть уникальным.</small>
        </div>

        <div class="form-field">
            <label for="description">Описание</label>
            <textarea id="description" name="description" rows="5" maxlength="2000"
                      aria-describedby="description-hint">{{ old('description') }}</textarea>
            <small class="form-hint" id="description-hint">До 2000 символов (необязательно).</small>
        </div>

        <button type="submit">Создать команду</button>
    </form>
@endsection
