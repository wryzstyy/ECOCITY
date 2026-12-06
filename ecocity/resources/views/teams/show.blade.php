@extends('layouts.app')

@section('title', $team->name . ' — Команда | EcoCity')
@section('meta_description', 'Страница команды «' . $team->name . '» на платформе EcoCity: состав участников, регистрации на мероприятия и управление.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <div class="btn-group mb-1">
                    @if ($team->isDisbanded())
                        <span class="badge badge-gray">Расформирована {{ \App\Support\DateTimeHelper::format($team->disbanded_at) }}</span>
                    @else
                        <span class="badge badge-green">Активна</span>
                    @endif
                    <span class="badge badge-blue">Участников: {{ $team->activeMemberships->count() }} / {{ $maxTeamSize }}</span>
                </div>
                <h1>{{ $team->name }}</h1>
                @if ($team->description)
                    <p class="muted pre-line">{{ $team->description }}</p>
                @endif
            </div>

            <div class="btn-group">
                @if ($isCaptain)
                    <a href="{{ route('teams.edit', $team) }}" class="btn btn-outline">Редактировать</a>
                @endif
                @if ($isMember && ! $team->isDisbanded())
                    <form method="POST" action="{{ route('teams.leave', $team) }}" class="inline-form" data-confirm="Вы уверены, что хотите покинуть команду?">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            {{ $isCaptain && $team->activeMemberships->count() === 1 ? 'Покинуть и расформировать' : 'Покинуть команду' }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('teams.index') }}" class="btn btn-secondary">Все команды</a>
            </div>
        </div>

        @if (! auth()->user()->isAdmin() && ! $userHasAnyTeam && ! $team->isDisbanded())
            <section class="card mb-3" aria-labelledby="join-team-heading">
                <h2 id="join-team-heading">Вступление в команду</h2>
                @if ($myPendingRequest)
                    <p>Вы уже подали заявку на вступление в эту команду ({{ \App\Support\DateTimeHelper::format($myPendingRequest->created_at) }}). Ожидайте решения капитана.</p>
                    <form method="POST" action="{{ route('teams.requests.withdraw', [$team, $myPendingRequest]) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Отозвать заявку</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('teams.apply', $team) }}" class="form-stack">
                        @csrf
                        <div class="form-group">
                            <label for="comment" class="form-label">Сопроводительный комментарий (необязательно)</label>
                            <textarea id="comment" name="comment" maxlength="500" class="form-control">{{ old('comment') }}</textarea>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary">Подать заявку</button>
                        </div>
                    </form>
                @endif
            </section>
        @endif

        <div class="grid grid-2">
            <section class="card" aria-labelledby="members-heading">
                <h2 id="members-heading">Состав команды</h2>
                @if ($team->activeMemberships->isEmpty())
                    <p class="muted">Активных участников нет.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Участник</th>
                                    <th>Дата вступления</th>
                                    @if ($isCaptain || auth()->user()->isAdmin())
                                        <th>Действия</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($team->activeMemberships as $membership)
                                    <tr>
                                        <td>
                                            <strong>{{ $membership->user?->name ?? '—' }}</strong>
                                            @if ($membership->is_captain)
                                                <span class="badge badge-green">Капитан</span>
                                            @endif
                                        </td>
                                        <td>{{ \App\Support\DateTimeHelper::format($membership->joined_at) }}</td>
                                        @if ($isCaptain || auth()->user()->isAdmin())
                                            <td>
                                                @if (! $membership->is_captain && $membership->user)
                                                    <form method="POST" action="{{ route('teams.kick', [$team, $membership->user]) }}" class="inline-form" data-confirm="Исключить участника из команды?">
                                                        @csrf
                                                        <button type="submit" class="btn btn-danger btn-sm">Исключить</button>
                                                    </form>
                                                @else
                                                    <span class="muted small-text">—</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card" aria-labelledby="team-regs-heading">
                <h2 id="team-regs-heading">Регистрации на мероприятия</h2>
                @if ($registrations->isEmpty())
                    <p class="muted">У команды пока нет регистраций на мероприятия.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Мероприятие</th>
                                    <th>Дата</th>
                                    <th>Статус регистрации</th>
                                    <th>Участников</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($registrations as $reg)
                                    <tr>
                                        <td>
                                            @if ($reg->event)
                                                <a href="/events/{{ $reg->event->id }}">{{ $reg->event->title }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $reg->event ? \App\Support\DateTimeHelper::format($reg->event->starts_at) : '—' }}</td>
                                        <td><span class="badge badge-blue">{{ $reg->status->label() }}</span></td>
                                        <td>{{ $reg->participants_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        @if ($isCaptain)
            <section class="card mt-3" aria-labelledby="captain-requests-heading">
                <h2 id="captain-requests-heading">Заявки на вступление ({{ $pendingRequests->count() }})</h2>
                @if ($pendingRequests->isEmpty())
                    <p class="muted">Новых заявок на рассмотрении нет.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Кандидат</th>
                                    <th>Комментарий</th>
                                    <th>Дата подачи</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingRequests as $req)
                                    <tr>
                                        <td><strong>{{ $req->user?->name ?? '—' }}</strong></td>
                                        <td><span class="pre-line">{{ $req->comment ?: '—' }}</span></td>
                                        <td>{{ \App\Support\DateTimeHelper::format($req->created_at) }}</td>
                                        <td>
                                            <div class="btn-group">
                                                <form method="POST" action="{{ route('teams.requests.approve', [$team, $req]) }}" class="inline-form">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm">Одобрить</button>
                                                </form>
                                                <details>
                                                    <summary class="btn btn-danger btn-sm">Отклонить</summary>
                                                    <form method="POST" action="{{ route('teams.requests.reject', [$team, $req]) }}" class="form-stack mt-1">
                                                        @csrf
                                                        <div class="form-group">
                                                            <label for="reject-comment-{{ $req->id }}" class="form-label small-text">Комментарий (необязательно)</label>
                                                            <input type="text" id="reject-comment-{{ $req->id }}" name="comment" class="form-control">
                                                        </div>
                                                        <button type="submit" class="btn btn-danger btn-sm">Подтвердить отказ</button>
                                                    </form>
                                                </details>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card mt-3" aria-labelledby="captain-invites-heading">
                <div class="page-header">
                    <div>
                        <h2 id="captain-invites-heading">Ссылки-приглашения</h2>
                        <p class="muted small-text mb-1">Полная ссылка отображается только один раз сразу после создания.</p>
                    </div>
                    <form method="POST" action="{{ route('teams.invites.store', $team) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">Создать приглашение</button>
                    </form>
                </div>

                @if (session('created_invite_url'))
                    <div class="alert alert-success">
                        <strong>Новая ссылка-приглашение (сохраните сейчас — повторно она показана не будет):</strong>
                        <div class="mt-1"><code>{{ session('created_invite_url') }}</code></div>
                    </div>
                @endif

                @if ($invitations->isEmpty())
                    <p class="muted">Приглашений пока не создано.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Создано</th>
                                    <th>Действует до</th>
                                    <th>Использований</th>
                                    <th>Статус</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invitations as $invite)
                                    <tr>
                                        <td>{{ \App\Support\DateTimeHelper::format($invite->created_at) }}</td>
                                        <td>{{ \App\Support\DateTimeHelper::format($invite->expires_at) }}</td>
                                        <td>{{ $invite->uses_count }} / {{ $invite->max_uses }}</td>
                                        <td><span class="badge badge-blue">{{ $invite->statusLabel() }}</span></td>
                                        <td>
                                            @if ($invite->isUsable())
                                                <form method="POST" action="{{ route('teams.invites.revoke', [$team, $invite]) }}" class="inline-form">
                                                    @csrf
                                                    <button type="submit" class="btn btn-danger btn-sm">Отозвать</button>
                                                </form>
                                            @else
                                                <span class="muted small-text">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($team->activeMemberships->count() > 1)
                <section class="card mt-3" aria-labelledby="transfer-heading">
                    <h2 id="transfer-heading">Передача прав капитана</h2>
                    <form method="POST" action="{{ route('teams.transfer', $team) }}" class="form-stack">
                        @csrf
                        <div class="grid grid-2">
                            <div class="form-group">
                                <label for="new_captain_id" class="form-label">Новый капитан <span class="required-mark">*</span></label>
                                <select id="new_captain_id" name="new_captain_id" required class="form-control">
                                    <option value="">— Выберите участника —</option>
                                    @foreach ($team->activeMemberships->where('is_captain', false) as $m)
                                        <option value="{{ $m->user_id }}">{{ $m->user?->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="current_password" class="form-label">Ваш текущий пароль <span class="required-mark">*</span></label>
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    required
                                    class="form-control @error('current_password') form-control--error @enderror"
                                    @error('current_password') aria-invalid="true" aria-describedby="transfer-pwd-error" @enderror
                                >
                                @error('current_password')
                                    <div id="transfer-pwd-error" class="form-error">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-outline">Передать права капитана</button>
                        </div>
                    </form>
                </section>
            @endif
        @endif

        @if (auth()->user()->isAdmin())
            <section class="card mt-3" aria-labelledby="history-heading">
                <h2 id="history-heading">История членства (администратор)</h2>
                @if ($membershipHistory->isEmpty())
                    <p class="muted">История членства пуста.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Пользователь</th>
                                    <th>Роль</th>
                                    <th>Вступил</th>
                                    <th>Вышел</th>
                                    <th>Причина выхода</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($membershipHistory as $hist)
                                    <tr>
                                        <td>{{ $hist->user?->name ?? '—' }}</td>
                                        <td>{{ $hist->is_captain ? 'Капитан' : 'Участник' }}</td>
                                        <td>{{ \App\Support\DateTimeHelper::format($hist->joined_at) }}</td>
                                        <td>{{ $hist->left_at ? \App\Support\DateTimeHelper::format($hist->left_at) : 'Активен' }}</td>
                                        <td>{{ $hist->leave_reason?->label() ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
