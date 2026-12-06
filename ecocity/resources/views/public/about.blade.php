@extends('layouts.app')

@section('title', 'О компании | EcoCity')
@section('meta_description', 'Узнайте о миссии, принципах и направлениях экологической деятельности компании EcoCity и значимости волонтёрского движения.')
@section('canonical', url('/about'))

@section('og_tags')
    <meta property="og:title" content="О компании EcoCity">
    <meta property="og:description" content="Миссия, принципы и направления деятельности волонтёрской платформы EcoCity.">
    <meta property="og:image" content="{{ asset('images/about-team.jpg') }}">
    <meta property="og:url" content="{{ url('/about') }}">
    <meta property="og:type" content="website">
@endsection

@section('content')
    <div class="container">
        <section class="grid grid-2 mb-3" aria-labelledby="about-heading">
            <div class="card">
                <h1 id="about-heading">О компании EcoCity</h1>
                <p>EcoCity — компания, организующая регулярные экологические мероприятия по уборке городских территорий, парков, скверов и берегов водоёмов. Мы объединяем добровольцев, формируем экологические инициативы и помогаем жителям командно заботиться о городской среде.</p>
                <h2>Наши принципы</h2>
                <ul>
                    <li><strong>Открытость</strong> — принять участие в акциях может каждый желающий.</li>
                    <li><strong>Безопасность</strong> — каждое мероприятие начинается с инструктажа, а участники получают перчатки и инвентарь.</li>
                    <li><strong>Ответственность</strong> — собранные отходы сортируются и передаются на переработку.</li>
                    <li><strong>Командная работа</strong> — участие проходит в составе команд, потому что вместе мы достигаем большего.</li>
                    <li><strong>Бережное отношение к природе</strong> — мы заботимся о растениях, животных и водоёмах.</li>
                </ul>
            </div>
            <div class="card">
                <img src="{{ asset('images/about-team.jpg') }}" alt="Команда волонтёров EcoCity" width="600" height="400">
                <h2 class="mt-2">Значимость волонтёрского движения</h2>
                <p class="mb-1">Волонтёры — сердце EcoCity. Городские службы не всегда успевают поддерживать чистоту во всех уголках города, а участие жителей позволяет быстро решать локальные экологические проблемы и формирует уважительное отношение к родному городу.</p>
            </div>
        </section>

        <section class="mb-3" aria-labelledby="directions-heading">
            <h2 id="directions-heading">Направления экологической деятельности</h2>
            <div class="grid grid-2">
                @foreach ($directions as $direction)
                    <article class="card">
                        <div class="card-media">
                            <img src="{{ asset($direction->placeholder_image) }}" alt="{{ $direction->name }}" width="400" height="225" loading="lazy">
                        </div>
                        <h3>{{ $direction->name }}</h3>
                        <p class="muted">{{ $direction->description }}</p>
                        <div class="btn-group">
                            <span class="badge badge-green">Опубликованных мероприятий: {{ $direction->published_events_count }}</span>
                            <a href="/events?direction={{ $direction->id }}" class="btn btn-outline btn-sm">Смотреть мероприятия</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>

    <x-stats-block :stats="$stats" heading="Наши результаты" />
@endsection
