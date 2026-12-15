@extends('layouts.app')

@section('title', 'Мероприятия — EcoCity')

@section('content')
    <h1>Мероприятия</h1>

    @auth
        @if(auth()->user()->isAdmin())
            <p><a class="button" href="{{ route('events.create') }}">Создать мероприятие</a></p>
        @endif
    @endauth

    {{-- Панель фильтров п. 7.3: только GET, работает без JavaScript --}}
    <form method="GET" action="{{ route('events.index') }}" class="filter-bar">
        <div class="form-field">
            <label for="f-direction">Направление</label>
            <select id="f-direction" name="direction">
                <option value="">Все направления</option>
                @foreach($directions as $direction)
                    <option value="{{ $direction->id }}" @selected($filters['direction'] === $direction->id)>
                        {{ $direction->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="f-status">Статус</label>
            <select id="f-status" name="status">
                <option value="">Все статусы</option>
                @foreach($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected($filters['status'] === $status['value'])>
                        {{ $status['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="f-from">Период с</label>
            <input id="f-from" name="from" type="date" value="{{ $filters['from'] }}">
        </div>

        <div class="form-field">
            <label for="f-to">Период по</label>
            <input id="f-to" name="to" type="date" value="{{ $filters['to'] }}">
        </div>

        <div class="form-field">
            <label for="f-search">Поиск по названию и адресу</label>
            <input id="f-search" name="search" type="search" value="{{ $filters['search'] }}">
        </div>

        <div class="form-field">
            <input id="f-free" name="free_places" type="checkbox" value="1" @checked(request()->boolean('free_places'))>
            <label for="f-free">Только со свободными местами</label>
        </div>

        <div class="form-field">
            <label for="f-sort">Сортировка</label>
            <select id="f-sort" name="sort">
                <option value="date" @selected($sort === 'date')>По дате проведения</option>
                <option value="free_seats" @selected($sort === 'free_seats')>По количеству свободных мест</option>
            </select>
        </div>

        <button type="submit">Применить</button>
    </form>

    @if($events->isEmpty())
        <p class="event-empty">Мероприятий не найдено. Попробуйте изменить фильтры.</p>
    @else
        <div class="event-grid">
            @foreach($events as $event)
                <article class="event-card">
                    <a href="{{ route('events.show', $event) }}" tabindex="-1" aria-hidden="true">
                        <img class="event-card-image" src="{{ $event->imageUrl() }}" alt="">
                    </a>

                    <div class="event-card-body">
                        <p class="badge badge-status badge-{{ $event->status->value }}">{{ $event->status->label() }}</p>

                        <h2 class="event-card-title">
                            <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                        </h2>

                        <p class="event-card-direction">{{ $event->direction?->name }}</p>

                        <p class="event-card-description">
                            {{ \App\Support\Seo::cardExcerpt((string) $event->description) }}
                        </p>

                        <p class="event-card-meta">
                            <span>{{ \App\Support\Format::datetime($event->starts_at) }}</span>
                            <span class="event-card-address">{{ $event->address }}</span>
                        </p>

                        <p class="event-card-seats">
                            Занято {{ $event->taken_seats ?? 0 }}, свободно {{ $event->freeSeats((int) ($event->taken_seats ?? 0)) }}
                        </p>

                        @if($myTeamId !== null && ($registration = $event->registrations->firstWhere('team_id', $myTeamId)) !== null)
                            <p class="event-card-my-registration">
                                Ваша команда: {{ $registration->status->label() }}
                            </p>
                        @endif

                        <p><a href="{{ route('events.show', $event) }}">Подробнее</a></p>
                    </div>
                </article>
            @endforeach
        </div>

        {{ $events->links() }}
    @endif
@endsection
