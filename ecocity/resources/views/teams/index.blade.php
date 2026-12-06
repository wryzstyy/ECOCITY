@extends('layouts.app')

@section('title', 'Команды | EcoCity')
@section('meta_description', 'Список волонтёрских команд EcoCity. Найдите команду или создайте собственную для участия в экологических акциях.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Команды волонтёров</h1>
                <p class="muted">Участие в мероприятиях EcoCity проходит в составе команд.</p>
            </div>
            @if (! auth()->user()->isAdmin())
                @if ($userMembership && $userMembership->team)
                    <a href="{{ route('teams.show', $userMembership->team) }}" class="btn btn-primary">Моя команда: {{ $userMembership->team->name }}</a>
                @else
                    <a href="{{ route('teams.create') }}" class="btn btn-primary">Создать команду</a>
                @endif
            @endif
        </div>

        <form method="GET" action="{{ route('teams.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="q" class="form-label">Поиск по названию</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Название команды..." class="form-control">
            </div>

            <div class="form-group">
                <label for="sort" class="form-label">Сортировка</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="name" @selected($filters['sort'] === 'name')>По названию</option>
                    <option value="members" @selected($filters['sort'] === 'members')>По количеству участников</option>
                </select>
            </div>

            <div class="form-group">
                <label for="dir" class="form-label">Порядок</label>
                <select id="dir" name="dir" class="form-control">
                    <option value="asc" @selected($filters['dir'] === 'asc')>По возрастанию</option>
                    <option value="desc" @selected($filters['dir'] === 'desc')>По убыванию</option>
                </select>
            </div>

            <div class="form-group">
                <label class="choice-item">
                    <input type="checkbox" name="has_free_slots" value="1" @checked($filters['has_free_slots'])>
                    <span>Есть свободные места</span>
                </label>
            </div>

            @if (auth()->user()->isAdmin())
                <div class="form-group">
                    <label class="choice-item">
                        <input type="checkbox" name="show_disbanded" value="1" @checked($filters['show_disbanded'])>
                        <span>Показать расформированные</span>
                    </label>
                </div>
            @endif

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="{{ route('teams.index') }}" class="btn btn-secondary">Сбросить</a>
            </div>
        </form>

        @if ($teams->isEmpty())
            <div class="card">
                <p class="muted mb-1">Команды по выбранным параметрам не найдены.</p>
            </div>
        @else
            <div class="grid grid-3">
                @foreach ($teams as $team)
                    <article class="card">
                        <div class="btn-group mb-1">
                            @if ($team->isDisbanded())
                                <span class="badge badge-gray">Расформирована</span>
                            @elseif ($team->active_memberships_count >= $maxTeamSize)
                                <span class="badge badge-yellow">Заполнена</span>
                            @else
                                <span class="badge badge-green">Есть места</span>
                            @endif
                        </div>

                        <h2><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></h2>

                        @if ($team->description)
                            <p class="muted small-text">{{ \Illuminate\Support\Str::limit($team->description, 140) }}</p>
                        @endif

                        <ul class="meta-list">
                            <li><strong>Капитан:</strong> {{ $team->captainMembership?->user?->name ?? '—' }}</li>
                            <li><strong>Участников:</strong> {{ $team->active_memberships_count }} из {{ $maxTeamSize }}</li>
                            <li><strong>Подтверждённых мероприятий:</strong> {{ $team->confirmed_registrations_count }}</li>
                        </ul>

                        <a href="{{ route('teams.show', $team) }}" class="btn btn-outline btn-sm">Подробнее</a>
                    </article>
                @endforeach
            </div>

            {{ $teams->links() }}
        @endif
    </div>
@endsection
