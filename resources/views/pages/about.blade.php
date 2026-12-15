@extends('layouts.app')

@section('title', 'О компании — EcoCity')

@php
    $metaDescription = __('meta.about.description');
    $canonical = url('/about');
@endphp

@section('content')
    <h1>О компании EcoCity</h1>

    <section class="home-section" aria-labelledby="about-description">
        <h2 id="about-description">Кто мы</h2>
        <p>
            EcoCity — компания, организующая экологические мероприятия по уборке городских
            территорий, парков, скверов и берегов водоёмов. Мы привлекаем волонтёров,
            формируем экологические инициативы и организуем участие добровольцев
            в мероприятиях по улучшению городской среды.
        </p>
        <p>
            Наши принципы: бережное отношение к природе, открытость и добровольность,
            безопасность участников, уважение к вкладу каждого волонтёра.
        </p>
    </section>

    {{-- Направления из БД с количеством опубликованных мероприятий (п. 4.2) --}}
    <section class="home-section" aria-labelledby="directions-heading">
        <h2 id="directions-heading">Направления деятельности</h2>
        <ul class="directions-list">
            @forelse($directions as $direction)
                <li>
                    <a href="{{ route('events.index', ['direction' => $direction->id]) }}">
                        {{ $direction->name }}
                    </a>
                    — опубликованных мероприятий: {{ $direction->published_events_count }}
                </li>
            @empty
                <li>Направления появятся после наполнения каталога.</li>
            @endforelse
        </ul>
    </section>

    <section class="home-section" aria-labelledby="significance-heading">
        <h2 id="significance-heading">Значимость волонтёрского движения</h2>
        <p>
            Волонтёрское движение объединяет людей, готовых своими руками менять город
            к лучшему. Участие в экомероприятиях — это не только чистые улицы и парки:
            это культура ответственности за общее пространство и живые связи
            между жителями.
        </p>
    </section>

    {{-- Тот же блок статистики, что и на главной (п. 4.2) --}}
    <x-stats-block :stats="$stats" />
@endsection
