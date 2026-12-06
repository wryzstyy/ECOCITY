@extends('layouts.app')

@section('title', 'Пользователи | EcoCity')
@section('meta_description', 'Управление учётными записями пользователей EcoCity, фильтрация, блокировка и экспорт в CSV.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Пользователи</h1>
                <p class="muted">Список зарегистрированных пользователей платформы, фильтрация и выгрузка в CSV.</p>
            </div>
            <a href="{{ route('users.export', request()->query()) }}" class="btn btn-outline">Экспорт в CSV</a>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="q" class="form-label">Поиск (имя, email, телефон)</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Имя, email или телефон..." class="form-control">
            </div>

            <div class="form-group">
                <label for="team_status" class="form-label">Команда</label>
                <select id="team_status" name="team_status" class="form-control">
                    <option value="">Все</option>
                    <option value="in_team" @selected($filters['team_status'] === 'in_team')>В команде</option>
                    <option value="without_team" @selected($filters['team_status'] === 'without_team')>Без команды</option>
                </select>
            </div>

            <div class="form-group">
                <label for="account_status" class="form-label">Статус</label>
                <select id="account_status" name="account_status" class="form-control">
                    <option value="">Все</option>
                    <option value="active" @selected($filters['account_status'] === 'active')>Активен</option>
                    <option value="blocked" @selected($filters['account_status'] === 'blocked')>Заблокирован</option>
                </select>
            </div>

            <div class="form-group">
                <label for="sort" class="form-label">Сортировка</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="created_at" @selected($filters['sort'] === 'created_at')>По дате регистрации</option>
                    <option value="name" @selected($filters['sort'] === 'name')>По имени</option>
                </select>
            </div>

            <div class="form-group">
                <label for="dir" class="form-label">Направление</label>
                <select id="dir" name="dir" class="form-control">
                    <option value="desc" @selected($filters['dir'] === 'desc')>По убыванию</option>
                    <option value="asc" @selected($filters['dir'] === 'asc')>По возрастанию</option>
                </select>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="{{ route('users.index') }}" class="btn btn-secondary">Сбросить</a>
            </div>
        </form>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if ($users->isEmpty())
            <div class="card">
                <p class="muted mb-1">Пользователи по заданным фильтрам не найдены.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Имя</th>
                            <th>Телефон</th>
                            <th>Эл. почта</th>
                            <th>Команда</th>
                            <th>Статус</th>
                            <th>Дата регистрации</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td>
                                    <strong>{{ $u->name }}</strong>
                                    @if ($u->isAdmin())
                                        <span class="badge badge-blue">Администратор</span>
                                    @endif
                                </td>
                                <td>{{ $u->formattedPhone() }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    @if ($u->activeMembership && $u->activeMembership->team)
                                        <a href="/teams/{{ $u->activeMembership->team->id }}">{{ $u->activeMembership->team->name }}</a>
                                        @if ($u->activeMembership->is_captain)
                                            <span class="badge badge-green">Капитан</span>
                                        @endif
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($u->is_blocked)
                                        <span class="badge badge-red">Заблокирован</span>
                                        @if ($u->blocked_reason)
                                            <div class="small-text muted pre-line mt-1">{{ $u->blocked_reason }}</div>
                                        @endif
                                    @else
                                        <span class="badge badge-green">Активен</span>
                                    @endif
                                </td>
                                <td>{{ \App\Support\DateTimeHelper::format($u->created_at) }}</td>
                                <td>
                                    @if ($u->isAdmin())
                                        <span class="muted small-text">—</span>
                                    @elseif ($u->is_blocked)
                                        <form method="POST" action="{{ route('users.unblock', $u) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">Разблокировать</button>
                                        </form>
                                    @else
                                        <details>
                                            <summary class="btn btn-danger btn-sm">Заблокировать</summary>
                                            <form method="POST" action="{{ route('users.block', $u) }}" class="form-stack mt-1">
                                                @csrf
                                                <div class="form-group">
                                                    <label for="block-reason-{{ $u->id }}" class="form-label small-text">Причина блокировки</label>
                                                    <textarea id="block-reason-{{ $u->id }}" name="reason" required minlength="5" class="form-control"></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-danger btn-sm">Подтвердить</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links() }}
        @endif
    </div>
@endsection
