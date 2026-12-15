{{-- Базовый макет EcoCity: шапка с навигацией по роли, счётчики-заготовки,
     подвал. Работает без JavaScript: мобильное меню на details/summary. --}}
@php
    $user = auth()->user();
    $unreadNotifications = $unreadNotifications ?? 0;
    $pendingApplications = $pendingApplications ?? 0;
    $current = request()->path() === '/' ? '' : request()->path();
    // SEO (п. 3.3): уникальные title/meta description, Open Graph и canonical
    // для каждой страницы; значения задаёт дочернее представление через секции.
    $metaDescription = trim((string) ($metaDescription ?? __('meta.default.description')));
    $ogImage = trim((string) ($ogImage ?? asset('images/og-default.svg')));
    $canonical = trim((string) ($canonical ?? url()->current()));
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'EcoCity — волонтёрские экомероприятия')</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="EcoCity">
    <meta property="og:title" content="@yield('title', 'EcoCity — волонтёрские экомероприятия')">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ $canonical }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a href="#main" class="skip-link">Перейти к основному содержимому</a>

    <header class="site-header">
        <div class="container">
            <details class="mobile-menu" open>
                <summary aria-label="Открыть меню">Меню</summary>
                <nav class="site-nav" aria-label="Основная навигация">
                    <a class="brand" href="/">EcoCity</a>
                    <a href="/about" @if($current === 'about') aria-current="page" @endif>О нас</a>
                    <a href="/events" @if($current === 'events') aria-current="page" @endif>Мероприятия</a>
                    <a href="/teams" @if($current === 'teams') aria-current="page" @endif>Команды</a>

                    @auth
                        <a href="/notifications" @if($current === 'notifications') aria-current="page" @endif>
                            Уведомления
                            <span class="badge" data-counter="unread-notifications">{{ $unreadNotifications }}</span>
                        </a>
                        <a href="/profile" @if($current === 'profile') aria-current="page" @endif>Профиль</a>
                    @endauth

                    @if($user?->isAdmin())
                        <a href="/applications" @if($current === 'applications') aria-current="page" @endif>
                            Заявки волонтёров
                            <span class="badge" data-counter="pending-applications">{{ $pendingApplications }}</span>
                        </a>
                        <a href="/users" @if($current === 'users') aria-current="page" @endif>Пользователи</a>
                        <a href="/audit" @if($current === 'audit') aria-current="page" @endif>Аудит</a>
                        <a href="/reports" @if($current === 'reports') aria-current="page" @endif>Отчёты</a>
                    @endif

                    @auth
                        <form method="POST" action="/logout">
                            @csrf
                            <button type="submit">Выход</button>
                        </form>
                    @else
                        <a href="/login" @if($current === 'login') aria-current="page" @endif>Вход</a>
                        <a href="/register" @if($current === 'register') aria-current="page" @endif>Регистрация</a>
                    @endauth
                </nav>
            </details>
        </div>
    </header>

    <main id="main" class="site-main">
        <div class="container">
            @if(session('success'))
                <p class="form-success" role="status">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p class="form-error" role="alert">{{ session('error') }}</p>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>EcoCity — платформа волонтёрских экомероприятий города WSK.</p>
            <p>Контакты: info@ecocity.wsk, +7 (700) 000-00-00 · {{ date('Y') }}</p>
        </div>
    </footer>
</body>
</html>
