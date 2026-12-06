@extends('layouts.app')

@section('title', 'EcoCity — Чистый город начинается с тебя')
@section('meta_description', 'EcoCity объединяет неравнодушных жителей для командной уборки парков, скверов, улиц и берегов водоёмов. Присоединяйтесь к волонтёрам!')
@section('canonical', url('/'))
@section('main_class', 'site-main--flush')

@section('og_tags')
    <meta property="og:title" content="EcoCity — Чистый город начинается с тебя">
    <meta property="og:description" content="Платформа волонтёрских экологических мероприятий по уборке и озеленению города.">
    <meta property="og:image" content="{{ asset('images/hero.jpg') }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:type" content="website">
@endsection

@section('content')
    <section class="hero">
        <div class="container">
            <h1>Сделаем наш город чище вместе</h1>
            <p>EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Участвуйте в командных уборках парков, скверов и берегов водоёмов — каждый час вашего времени делает городскую среду лучше.</p>
            <div class="btn-group mt-2">
                <a href="{{ $cta['url'] }}" class="btn btn-accent">{{ $cta['label'] }}</a>
                <a href="/events" class="btn btn-secondary">Смотреть мероприятия</a>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="mission-heading">
        <div class="container">
            <h2 id="mission-heading">Миссия и цели EcoCity</h2>
            <p>Мы создаём сообщество людей, которым небезразличен их город. Наша миссия — превратить заботу об окружающей среде в повседневную привычку каждого жителя и сделать участие в эко-инициативах простым и доступным.</p>
            <div class="grid grid-4 mt-2">
                <article class="card">
                    <img src="{{ asset('icons/tree.svg') }}" alt="" class="icon-md mb-1" width="32" height="32">
                    <h3>Чистые парки и берега</h3>
                    <p class="muted mb-1">Регулярно очищаем парки, скверы, улицы и берега водоёмов от бытового мусора.</p>
                </article>
                <article class="card">
                    <img src="{{ asset('icons/team.svg') }}" alt="" class="icon-md mb-1" width="32" height="32">
                    <h3>Вовлечение жителей</h3>
                    <p class="muted mb-1">Объединяем жителей всех возрастов в дружные волонтёрские команды.</p>
                </article>
                <article class="card">
                    <img src="{{ asset('icons/sprout.svg') }}" alt="" class="icon-md mb-1" width="32" height="32">
                    <h3>Больше зелени</h3>
                    <p class="muted mb-1">Увеличиваем количество зелёных зон, высаживаем деревья и кустарники.</p>
                </article>
                <article class="card">
                    <img src="{{ asset('icons/recycle.svg') }}" alt="" class="icon-md mb-1" width="32" height="32">
                    <h3>Раздельный сбор</h3>
                    <p class="muted mb-1">Формируем культуру сортировки отходов и отправляем вторсырьё на переработку.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-mint" aria-labelledby="benefits-heading">
        <div class="container">
            <h2 id="benefits-heading">Почему стоит участвовать</h2>
            <div class="grid grid-3">
                <article class="card">
                    <h3>Реальный результат</h3>
                    <p class="muted mb-1">Уже после первого субботника вы увидите, как преображается любимое место в городе.</p>
                </article>
                <article class="card">
                    <h3>Команда единомышленников</h3>
                    <p class="muted mb-1">Работайте вместе с друзьями, коллегами или знакомьтесь с активными жителями города.</p>
                </article>
                <article class="card">
                    <h3>Удобный график</h3>
                    <p class="muted mb-1">Выбирайте акции в будни утром, вечером или в выходные дни в удобном районе.</p>
                </article>
                <article class="card">
                    <h3>Всё необходимое на месте</h3>
                    <p class="muted mb-1">Перчатки, мешки, инвентарь и инструктаж по безопасности предоставляются организаторами.</p>
                </article>
                <article class="card">
                    <h3>Опыт и учёт участия</h3>
                    <p class="muted mb-1">История ваших мероприятий и подтверждённое присутствие сохраняются в личном профиле.</p>
                </article>
                <article class="card">
                    <h3>Забота о будущем</h3>
                    <p class="muted mb-1">Вместе мы создаём комфортную и здоровую городскую среду для будущих поколений.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="upcoming-heading">
        <div class="container">
            <div class="page-header">
                <div>
                    <h2 id="upcoming-heading">Предстоящие мероприятия</h2>
                    <p class="muted mb-1">Выберите экологическую акцию и примите участие вместе со своей командой.</p>
                </div>
                <a href="/events" class="btn btn-outline">Экологические мероприятия</a>
            </div>

            @if ($upcomingEvents->isEmpty())
                <div class="card">
                    <p class="muted mb-1">В ближайшее время новых мероприятий не запланировано. Загляните позже или следите за обновлениями.</p>
                </div>
            @else
                <div class="grid grid-3">
                    @foreach ($upcomingEvents as $event)
                        <article class="card">
                            <div class="card-media">
                                <img src="{{ $event->thumbUrl() }}" alt="{{ $event->title }}" width="400" height="225" loading="lazy">
                            </div>
                            <div class="btn-group mb-1">
                                <span class="badge badge-blue">{{ $event->direction?->name }}</span>
                                <span class="badge {{ $event->status === \App\Enums\EventStatus::RegistrationOpen ? 'badge-green' : 'badge-yellow' }}">
                                    {{ $event->status->label() }}
                                </span>
                            </div>
                            <h3><a href="/events/{{ $event->id }}">{{ $event->title }}</a></h3>
                            <p class="muted small-text">{{ $event->shortDescription(200) }}</p>
                            <ul class="meta-list">
                                <li class="meta-row">
                                    <img src="{{ asset('icons/calendar.svg') }}" alt="" class="icon-sm" width="18" height="18">
                                    <span>{{ \App\Support\DateTimeHelper::format($event->starts_at) }}</span>
                                </li>
                                <li class="meta-row">
                                    <img src="{{ asset('icons/location.svg') }}" alt="" class="icon-sm" width="18" height="18">
                                    <span>{{ $event->address }}</span>
                                </li>
                                <li class="meta-row">
                                    <img src="{{ asset('icons/team.svg') }}" alt="" class="icon-sm" width="18" height="18">
                                    <span>Занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->max_participants }}</span>
                                </li>
                            </ul>
                            <a href="/events/{{ $event->id }}" class="btn btn-primary btn-sm">Подробнее</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <x-stats-block :stats="$stats" heading="EcoCity в цифрах" />

    @guest
        <section class="section" aria-labelledby="cta-volunteer-heading">
            <div class="container">
                <div class="card grid grid-2">
                    <div>
                        <h2 id="cta-volunteer-heading">Готовы изменить город к лучшему?</h2>
                        <p>Заполните короткую заявку волонтёра или сразу зарегистрируйтесь на платформе, соберите команду и выходите на ближайшую экологическую акцию.</p>
                        <div class="btn-group mt-2">
                            <a href="/volunteer" class="btn btn-primary">Стать волонтёром</a>
                            <a href="/register" class="btn btn-outline">Зарегистрироваться</a>
                        </div>
                    </div>
                    <div>
                        <img src="{{ asset('images/volunteer.jpg') }}" alt="Волонтёры EcoCity на уборке" width="600" height="400" loading="lazy">
                    </div>
                </div>
            </div>
        </section>
    @endguest
@endsection
