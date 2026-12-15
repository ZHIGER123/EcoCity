@extends('layouts.app')

@section('title', ($event === null ? 'Новое мероприятие' : 'Редактирование мероприятия') . ' — EcoCity')

@section('content')
    <h1>{{ $event === null ? 'Новое мероприятие' : 'Редактирование: '.$event->title }}</h1>

    @if(session('success'))
        <p class="form-success" role="status">{{ session('success') }}</p>
    @endif

    @if($event !== null && $errors->any())
        <div class="form-error" role="alert">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST"
          action="{{ $event === null ? route('events.store') : route('events.edit', $event) }}"
          enctype="multipart/form-data" class="form">
        @csrf

        @if($event !== null)
            {{-- Оптимистическая блокировка: версия записи на момент открытия формы (п. 7.6) --}}
            <input type="hidden" name="version" value="{{ old('version', $event->version) }}">
        @endif

        <div class="form-field">
            <label for="title">Название</label>
            <input id="title" name="title" type="text" required minlength="5" maxlength="150"
                   value="{{ old('title', $event?->title) }}" aria-describedby="title-hint">
            <small class="form-hint" id="title-hint">От 5 до 150 символов.</small>
        </div>

        <div class="form-field">
            <label for="activity_direction_id">Направление деятельности</label>
            <select id="activity_direction_id" name="activity_direction_id" required>
                <option value="">— выберите направление —</option>
                @foreach($directions as $direction)
                    <option value="{{ $direction->id }}"
                            @selected(old('activity_direction_id', $event?->activity_direction_id) == $direction->id)>
                        {{ $direction->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="description">Описание</label>
            <textarea id="description" name="description" rows="8" required minlength="50" maxlength="10000"
                      aria-describedby="description-hint">{{ old('description', $event?->description) }}</textarea>
            <small class="form-hint" id="description-hint">Многострочный текст, от 50 до 10 000 символов.</small>
        </div>

        <div class="form-field">
            <label for="address">Адрес места проведения</label>
            <input id="address" name="address" type="text" required maxlength="255"
                   value="{{ old('address', $event?->address) }}">
        </div>

        <div class="form-field">
            <label for="starts_at">Дата и время начала</label>
            <input id="starts_at" name="starts_at" type="datetime-local" required
                   value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}">
        </div>

        <div class="form-field">
            <label for="ends_at">Дата и время окончания</label>
            <input id="ends_at" name="ends_at" type="datetime-local" required
                   value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}"
                   aria-describedby="ends-hint">
            <small class="form-hint" id="ends-hint">Позже начала, длительность — не более 12 часов.</small>
        </div>

        <div class="form-field">
            <label for="max_participants">Максимальное количество участников</label>
            <input id="max_participants" name="max_participants" type="number" required
                   min="{{ config('ecocity.min_team_size') }}" max="1000"
                   value="{{ old('max_participants', $event?->max_participants) }}"
                   aria-describedby="limit-hint">
            <small class="form-hint" id="limit-hint">От {{ config('ecocity.min_team_size') }} до 1000.</small>
        </div>

        <div class="form-field">
            <label for="registration_starts_at">Начало регистрации</label>
            <input id="registration_starts_at" name="registration_starts_at" type="datetime-local" required
                   value="{{ old('registration_starts_at', $event?->registration_starts_at?->format('Y-m-d\TH:i')) }}">
        </div>

        <div class="form-field">
            <label for="registration_ends_at">Окончание регистрации</label>
            <input id="registration_ends_at" name="registration_ends_at" type="datetime-local" required
                   value="{{ old('registration_ends_at', $event?->registration_ends_at?->format('Y-m-d\TH:i')) }}"
                   aria-describedby="regends-hint">
            <small class="form-hint" id="regends-hint">Не раньше начала регистрации и не позже начала мероприятия.</small>
        </div>

        <div class="form-field">
            <label for="image">Изображение</label>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="image-hint">
            <small class="form-hint" id="image-hint">JPEG, PNG или WebP, не более 2 МБ, не менее 800×450 px.
                Пропорции 16:9 — по центру.</small>
        </div>

        @if($event !== null && $event->image_preview_path !== null)
            <div class="form-field">
                <input id="remove_image" name="remove_image" type="checkbox" value="1"
                       @checked(old('remove_image'))>
                <label for="remove_image">Удалить изображение</label>
            </div>
        @endif

        <button type="submit">{{ $event === null ? 'Создать мероприятие' : 'Сохранить изменения' }}</button>
    </form>
@endsection
