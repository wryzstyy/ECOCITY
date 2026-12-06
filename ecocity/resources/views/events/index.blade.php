@extends('layouts.app')

@section('title', 'Экологические мероприятия | EcoCity')
@section('meta_description', 'Календарь волонтёрских экологических мероприятий EcoCity: уборка парков, берегов водоёмов, улиц и озеленение города.')
@section('canonical', $canonicalUrl)

@section('og_tags')
    <meta property="og:title" content="Экологические мероприятия EcoCity">
    <meta property="og:description" content="Выбирайте предстоящие субботники и акции по озеленению в составе команды.">
    <meta property="og:image" content="{{ asset('images/event-park.jpg') }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
@endsection

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Экологические мероприятия</h1>
                <p class="muted">Выбирайте акции по уборке парков, скверов, улиц, берегов водоёмов и озеленению города.</p>
            </div>
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('events.create') }}" class="btn btn-primary">Создать мероприятие</a>
            @endif
        </div>

        <form method="GET" action="{{ route('events.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="direction" class="form-label">Направление</label>
                <select id="direction" name="direction" class="form-control">
                    <option value="">Все направления</option>
                    @foreach ($directions as $dir)
                        <option value="{{ $dir->id }}" @selected((string) $filters['direction'] === (string) $dir->id)>
                            {{ $dir->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="status" class="form-label">Статус</label>
                <select id="status" name="status" class="form-control">
                    <option value="">Все статусы</option>
                    @foreach ($visibleStatuses as $st)
                        <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>
                            {{ $st->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="date_from" class="form-label">Дата с</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="date_to" class="form-label">Дата по</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="q" class="form-label">Поиск (название или адрес)</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Название или место..." class="form-control">
            </div>

            <div class="form-group">
                <label for="sort" class="form-label">Сортировка</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="date" @selected($filters['sort'] === 'date')>По дате проведения</option>
                    <option value="free_seats" @selected($filters['sort'] === 'free_seats')>По свободным местам</option>
                </select>
            </div>

            <div class="form-group">
                <label class="choice-item">
                    <input type="checkbox" name="only_free" value="1" @checked($filters['only_free'])>
                    <span>Только со свободными местами</span>
                </label>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="{{ route('events.index') }}" class="btn btn-secondary">Сбросить</a>
            </div>
        </form>

        @if ($events->isEmpty())
            <div class="card">
                <p class="muted mb-1">Мероприятия по выбранным фильтрам не найдены.</p>
            </div>
        @else
            <div class="grid grid-3">
                @foreach ($events as $event)
                    @php
                        $badgeClass = match ($event->status) {
                            \App\Enums\EventStatus::RegistrationOpen => 'badge-green',
                            \App\Enums\EventStatus::RegistrationClosed => 'badge-yellow',
                            \App\Enums\EventStatus::Completed => 'badge-blue',
                            \App\Enums\EventStatus::Cancelled => 'badge-red',
                            default => 'badge-gray',
                        };
                        $captainReg = $captainRegistrations->get($event->id);
                    @endphp
                    <article class="card">
                        <div class="card-media">
                            <img src="{{ $event->thumbUrl() }}" alt="{{ $event->title }}" width="400" height="225" loading="lazy">
                        </div>

                        <div class="btn-group mb-1">
                            <span class="badge badge-blue">{{ $event->direction?->name }}</span>
                            <span class="badge {{ $badgeClass }}">{{ $event->status->label() }}</span>
                        </div>

                        <h2><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h2>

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

                        @if ($captainReg)
                            <p class="small-text mb-1">
                                <strong>Ваша команда:</strong>
                                <span class="badge badge-blue">{{ $captainReg->status->label() }}</span>
                            </p>
                        @endif

                        <a href="{{ route('events.show', $event) }}" class="btn btn-primary btn-sm">Подробнее</a>
                    </article>
                @endforeach
            </div>

            {{ $events->links() }}
        @endif
    </div>
@endsection
