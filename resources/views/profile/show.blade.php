@extends('layouts.app')

@section('title', 'Профиль — EcoCity')

@section('content')
    <h1>Профиль</h1>

    <dl class="profile-card">
        <dt>Имя</dt><dd>{{ $user->name }}</dd>
        <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($user->phone) }}</dd>
        <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
        <dt>Дата регистрации</dt><dd>{{ $user->created_at->format('d.m.Y H:i') }}</dd>
        <dt>Команда</dt>
        <dd>
            @if($team)
                <a href="/teams/{{ $team->id }}">{{ $team->name }}</a>@if($isCaptain) <span class="badge">Капитан</span>@endif
            @else
                Не состоит в команде
            @endif
        </dd>
    </dl>

    @if($preferences)
        <section aria-labelledby="prefs-title">
            <h2 id="prefs-title">Предпочтения из заявки волонтёра</h2>
            <p>{{ $preferences->participation_format->label() }}@if($preferences->team_name) — команда «{{ $preferences->team_name }}»@endif</p>
            @if($preferences->direction)
                <p>Направление: {{ $preferences->direction->name }}</p>
            @endif
            @if($preferences->available_time)
                <p>Удобное время: {{ implode(', ', $preferences->available_time) }}</p>
            @endif
            @if($preferences->comment)
                <p>Комментарий: {{ $preferences->comment }}</p>
            @endif
        </section>
    @endif

    <section aria-labelledby="my-events-title">
        <h2 id="my-events-title">Мои мероприятия</h2>

        <h3>Предстоящие</h3>
        @forelse($upcoming as $participant)
            <article class="event-card">
                <h4>{{ $participant->registration->event->name }}</h4>
                <p>Начало: {{ $participant->registration->event->starts_at->format('d.m.Y H:i') }}</p>
            </article>
        @empty
            <p>Нет предстоящих мероприятий.</p>
        @endforelse

        <h3>История участия</h3>
        @forelse($history as $participant)
            <article class="event-card">
                <h4>{{ $participant->registration->event->name }}</h4>
                <p>Завершено: {{ $participant->registration->event->ends_at->format('d.m.Y H:i') }}</p>
                <p>
                    @if($participant->attendanceMark && $participant->attendanceMark->present)
                        <span class="badge">Присутствовал</span>
                    @else
                        <span class="badge badge-muted">Отсутствовал</span>
                    @endif
                </p>
            </article>
        @empty
            <p>История пуста.</p>
        @endforelse
    </section>

    <p><a href="{{ route('profile.edit') }}">Редактировать данные</a> · <a href="{{ route('profile.password') }}">Сменить пароль</a></p>
@endsection
