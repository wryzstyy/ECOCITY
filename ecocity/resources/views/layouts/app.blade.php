<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EcoCity — Экологические волонтёрские мероприятия')</title>
    <meta name="description" content="@yield('meta_description', 'EcoCity — платформа волонтёрских экологических мероприятий по уборке и озеленению городских территорий.')">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    @hasSection('og_tags')
        @yield('og_tags')
    @endif
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo/ecocity-emblem.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a href="#main-content" class="skip-link">Перейти к содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="brand-link" aria-label="EcoCity — на главную">
                <img src="{{ asset('logo/ecocity-emblem.svg') }}" alt="" class="brand-emblem" width="36" height="36">
                <span>EcoCity</span>
            </a>

            <nav class="desktop-nav" aria-label="Основная навигация">
                @include('partials.nav-items')
            </nav>

            <details class="mobile-nav">
                <summary class="mobile-nav-toggle" aria-label="Открыть меню навигации">Меню</summary>
                <nav class="mobile-nav-panel" aria-label="Мобильная навигация">
                    @include('partials.nav-items')
                </nav>
            </details>
        </div>
    </header>

    <main id="main-content" class="site-main @yield('main_class')">
        @if (session('success') || session('error') || session('warning') || session('info'))
            <div class="container">
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                @endif
                @if (session('warning'))
                    <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
                @endif
                @if (session('info'))
                    <div class="alert alert-info" role="status">{{ session('info') }}</div>
                @endif
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <h2>EcoCity</h2>
                    <p class="small-text">Чистый город начинается с тебя. Организуем экологические акции и объединяем волонтёров для заботы о городской среде.</p>
                </div>
                <div>
                    <h3>Разделы сайта</h3>
                    <ul class="footer-links">
                        <li><a href="/">Главная</a></li>
                        <li><a href="/about">О компании</a></li>
                        <li><a href="/events">Экологические мероприятия</a></li>
                        <li><a href="/volunteer">Как стать волонтёром</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Контакты</h3>
                    <ul class="footer-links">
                        <li>г. Астана, ул. Кенесары, 40, офис 12</li>
                        <li>Телефон: <a href="tel:+77172551234">+7 (7172) 55-12-34</a></li>
                        <li>Эл. почта: <a href="mailto:info@ecocity.kz">info@ecocity.kz</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Мы в соцсетях</h3>
                    <ul class="footer-links">
                        <li><a href="#instagram">Instagram</a></li>
                        <li><a href="#telegram">Telegram</a></li>
                        <li><a href="#youtube">YouTube</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; {{ now()->year }} EcoCity. Все права защищены.</span>
                <span>Платформа волонтёрских экологических мероприятий</span>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
