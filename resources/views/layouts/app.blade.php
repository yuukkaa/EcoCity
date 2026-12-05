<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity — Платформа волонтёрских экологических мероприятий')</title>
    <meta name="description" content="@yield('meta_description', 'EcoCity — публичный сайт и платформа волонтёрских экологических мероприятий.')">
    @stack('meta')
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/ecocity-emblem.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Перейти к содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand-link" href="{{ route('home') }}" aria-label="EcoCity — на главную">
                <img class="brand-logo" src="{{ asset('assets/logo/ecocity-logo.svg') }}" alt="EcoCity">
            </a>

            <nav class="nav-desktop" aria-label="Основная навигация">
                @include('layouts.nav-items')
            </nav>

            <details class="nav-mobile">
                <summary>Меню</summary>
                <nav class="nav-mobile-panel" aria-label="Мобильная навигация">
                    @include('layouts.nav-items')
                </nav>
            </details>
        </div>
    </header>

    <main id="main-content" class="site-main" tabindex="-1">
        @hasSection('full_bleed')
            @if (session('success') || session('error') || session('warning'))
                <div class="container mt-2">
                    @include('layouts.flash')
                </div>
            @endif
            @yield('content')
        @else
            <div class="container">
                @include('layouts.flash')
                @yield('content')
            </div>
        @endif
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <img src="{{ asset('assets/logo/ecocity-logo-white.svg') }}" alt="EcoCity" height="36">
                    <p class="mt-1">Платформа волонтёрских экологических мероприятий. Чистый город начинается с тебя.</p>
                </div>
                <div>
                    <h2 class="footer-heading">Разделы</h2>
                    <ul class="footer-list">
                        <li><a href="{{ route('home') }}">Главная</a></li>
                        <li><a href="{{ route('about') }}">О компании</a></li>
                        <li><a href="{{ route('events.index') }}">Экологические мероприятия</a></li>
                        <li><a href="{{ route('volunteer.create') }}">Как стать волонтёром</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="footer-heading">Контакты</h2>
                    <ul class="footer-list">
                        <li>ул. Кенесары, 40, офис 12, Астана</li>
                        <li><a href="tel:+77172551234">+7 (7172) 55-12-34</a></li>
                        <li><a href="mailto:info@ecocity.kz">info@ecocity.kz</a></li>
                        <li>
                            Соцсети:
                            <a href="#instagram">Instagram</a> ·
                            <a href="#telegram">Telegram</a> ·
                            <a href="#youtube">YouTube</a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; {{ date('Y') }} EcoCity. Все права защищены.
            </div>
        </div>
    </footer>
</body>
</html>
