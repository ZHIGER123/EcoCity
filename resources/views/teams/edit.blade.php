@extends('layouts.app')

@section('title', 'Редактирование команды — EcoCity')

@section('content')
    <h1>Редактирование команды «{{ $team->name }}»</h1>

    <form method="POST" action="{{ route('teams.update', $team) }}" class="form">
        @csrf

        <div class="form-field">
            <label for="name">Название</label>
            <input id="name" name="name" type="text" required minlength="3" maxlength="50"
                   value="{{ old('name', $team->name) }}" aria-describedby="name-hint">
            <small class="form-hint" id="name-hint">От 3 до 50 символов; название должно быть уникальным.</small>
        </div>

        <div class="form-field">
            <label for="description">Описание</label>
            <textarea id="description" name="description" rows="5" maxlength="2000"
                      aria-describedby="description-hint">{{ old('description', $team->description) }}</textarea>
            <small class="form-hint" id="description-hint">До 2000 символов (необязательно).</small>
        </div>

        <button type="submit">Сохранить</button>
        <a class="button" href="{{ route('teams.show', $team) }}">Отмена</a>
    </form>
@endsection
