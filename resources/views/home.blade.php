@extends('layouts.app')

@section('title', 'EcoCity — волонтёрские экомероприятия')

@php
    $metaDescription = __('meta.home.description');
    $canonical = url('/');
@endphp

@section('content')
    {{-- Главный баннер с призывом по роли (п. 4.1) --}}
    <section class="hero" aria-labelledby="hero-heading">
        <h1 id="hero-heading">EcoCity — волонтёрские экомероприятия</h1>
        <p class="hero-lead">
            Мы объединяем горожан, которым небезразлична среда: команды добровольцев
            убирают парки, скверы и берега водоёмов, участвуют в озеленении
            и экологических инициативах города.
        </p>
        <p class="hero-action">
            <a class="button button-primary" href="{{ $callToAction['href'] }}">{{ $callToAction['label'] }}</a>
        </p>
    </section>

    {{-- Миссия и цели (п. 4.1) --}}
    <section class="home-section" aria-labelledby="mission-heading">
        <h2 id="mission-heading">Наша миссия</h2>
        <p>
            EcoCity делает город чище и зеленее совместными усилиями жителей.
            Мы формируем экологические инициативы, помогаем волонтёрам объединяться
            в команды и организуем регулярные мероприятия по улучшению городской среды.
        </p>
        <ul class="mission-goals">
            <li>Уборка городских территорий, парков, скверов и берегов водоёмов.</li>
            <li>Озеленение и уход за деревьями и клумбами.</li>
            <li>Экологическое просвещение и культура осознанного потребления.</li>
        </ul>
    </section>

    {{-- Преимущества (п. 4.1) --}}
    <section class="home-section" aria-labelledby="benefits-heading">
        <h2 id="benefits-heading">Почему стоит участвовать</h2>
        <div class="benefits-grid">
            <article class="benefit-card">
                <h3>Польза городу</h3>
                <p>Каждое мероприятие — заметный вклад в чистоту и зелёный облик города.</p>
            </article>
            <article class="benefit-card">
                <h3>Команда единомышленников</h3>
                <p>Знакомства с активными людьми и совместная работа в дружной команде.</p>
            </article>
            <article class="benefit-card">
                <h3>Опыт и навыки</h3>
                <p>Организационные и экологические знания, которые пригодятся в жизни.</p>
            </article>
        </div>
    </section>

    {{-- Ровно 3 ближайшие карточки (п. 4.1) --}}
    <section class="home-section" aria-labelledby="events-heading">
        <h2 id="events-heading">Ближайшие мероприятия</h2>

        @if($events->isEmpty())
            <p class="event-empty">Скоро здесь появятся ближайшие мероприятия. Следите за обновлениями.</p>
        @else
            <div class="event-grid">
                @foreach($events as $event)
                    <article class="event-card">
                        <a href="{{ route('events.show', $event) }}" tabindex="-1" aria-hidden="true">
                            <img class="event-card-image" src="{{ $event->imageUrl() }}" alt="">
                        </a>

                        <div class="event-card-body">
                            <p class="badge badge-status badge-{{ $event->status->value }}">{{ $event->status->label() }}</p>

                            <h3 class="event-card-title">
                                <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                            </h3>

                            <p class="event-card-direction">{{ $event->direction?->name }}</p>

                            <p class="event-card-meta">
                                <span>{{ \App\Support\Format::datetime($event->starts_at) }}</span>
                                <span class="event-card-address">{{ $event->address }}</span>
                            </p>

                            <p class="event-card-seats">
                                Занято {{ $event->taken_seats ?? 0 }}, свободно {{ $event->freeSeats((int) ($event->taken_seats ?? 0)) }}
                            </p>

                            <p><a href="{{ route('events.show', $event) }}">Подробнее</a></p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <p><a class="button" href="{{ route('events.index') }}">Все мероприятия</a></p>
    </section>

    <x-stats-block :stats="$stats" />

    {{-- Призыв стать волонтёром — гостям (п. 4.1) --}}
    @guest
        <section class="home-section volunteer-cta" aria-labelledby="cta-heading">
            <h2 id="cta-heading">Станьте волонтёром EcoCity</h2>
            <p>Подайте предварительную заявку — администратор свяжется с вами и поможет вступить в сообщество.</p>
            <p><a class="button button-primary" href="{{ route('volunteer.show') }}">Стать волонтёром</a></p>
        </section>
    @endguest
@endsection
