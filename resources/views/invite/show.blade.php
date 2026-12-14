@extends('layouts.app')

@section('title', 'Приглашение в команду «'.$team->name.'» — EcoCity')

@section('content')
    <h1>Приглашение в команду</h1>

    <section>
        <h2>{{ $team->name }}</h2>
        <p>{{ $team->description ?? 'Описание не заполнено.' }}</p>
        <p>Капитан: <strong>{{ $team->captain?->name ?? '—' }}</strong></p>
        <p>Участников: {{ $membersCount }} из {{ $membersLimit }}</p>
    </section>

    @guest
        <section>
            <p>Чтобы вступить в команду «{{ $team->name }}», войдите или зарегистрируйтесь.</p>
            <a class="button" href="{{ route('login') }}?redirect={{ urlencode(url()->current()) }}">Войти</a>
            <a class="button" href="{{ route('register') }}?redirect={{ urlencode(url()->current()) }}">Зарегистрироваться</a>
        </section>
    @else
        @if(auth()->user()->activeTeam)
            <section>
                <p class="form-error">{{ __('messages.must_leave_current_team', ['team' => $team->name]) }}</p>
            </section>
        @else
            <section>
                <form method="POST" action="{{ route('invite.join', $token) }}">
                    @csrf
                    <button type="submit">Вступить в команду</button>
                </form>
            </section>
        @endif
    @endguest
@endsection
