@extends('layouts.app')

@section('title', $event->title . ' | EcoCity')
@section('meta_description', $event->metaDescription())
@section('canonical', url('/events/' . $event->id))

@section('og_tags')
    <meta property="og:title" content="{{ $event->title }} | EcoCity">
    <meta property="og:description" content="{{ $event->metaDescription() }}">
    <meta property="og:image" content="{{ $event->fullImageUrl() }}">
    <meta property="og:url" content="{{ url('/events/' . $event->id) }}">
    <meta property="og:type" content="article">
@endsection

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <div class="btn-group mb-1">
                    <span class="badge badge-blue">{{ $event->direction?->name }}</span>
                    <span class="badge {{ $event->status === \App\Enums\EventStatus::RegistrationOpen ? 'badge-green' : ($event->status === \App\Enums\EventStatus::Cancelled ? 'badge-red' : 'badge-yellow') }}">
                        {{ $event->status->label() }}
                    </span>
                </div>
                <h1>{{ $event->title }}</h1>
            </div>

            <div class="btn-group">
                @if ($isAdmin)
                    <a href="{{ route('events.edit', $event) }}" class="btn btn-outline">Редактировать</a>
                    @if ($event->status === \App\Enums\EventStatus::Draft)
                        <form method="POST" action="{{ route('events.destroy', $event) }}" class="inline-form" data-confirm="Удалить черновик мероприятия?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Удалить черновик</button>
                        </form>
                    @endif
                @endif
                <a href="{{ route('events.index') }}" class="btn btn-secondary">Все мероприятия</a>
            </div>
        </div>

        @if ($event->status === \App\Enums\EventStatus::Cancelled && $event->cancel_reason)
            <div class="alert alert-error" role="alert">
                <strong>Мероприятие отменено.</strong> Причина: <span class="pre-line">{{ $event->cancel_reason }}</span>
            </div>
        @endif

        <div class="grid grid-2 mb-3">
            <div class="card">
                <div class="card-media">
                    <img src="{{ $event->fullImageUrl() }}" alt="{{ $event->title }}" width="1200" height="675">
                </div>
                <h2>Описание</h2>
                <p class="pre-line">{{ $event->description }}</p>
            </div>

            <div class="form-stack">
                <section class="card" aria-labelledby="event-details-heading">
                    <h2 id="event-details-heading">Информация о мероприятии</h2>
                    <ul class="meta-list">
                        <li><strong>Начало:</strong> {{ \App\Support\DateTimeHelper::format($event->starts_at) }} (Asia/Almaty)</li>
                        <li><strong>Окончание:</strong> {{ \App\Support\DateTimeHelper::format($event->ends_at) }} ({{ $event->durationLabel() }})</li>
                        <li><strong>Место проведения:</strong> {{ $event->address }}</li>
                        <li><strong>Период регистрации:</strong> {{ \App\Support\DateTimeHelper::format($event->registration_starts_at) }} — {{ \App\Support\DateTimeHelper::format($event->registration_ends_at) }}</li>
                        <li><strong>Места:</strong> занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->max_participants }}</li>
                        <li><strong>В листе ожидания:</strong> {{ $event->waitlisted_registrations_count }} команд(ы)</li>
                    </ul>
                </section>

                <section class="card" aria-labelledby="participation-heading">
                    <h2 id="participation-heading">Участие в мероприятии</h2>

                    @guest
                        <p class="muted">Участие в мероприятиях возможно только в составе команды. Войдите в систему, чтобы зарегистрировать команду.</p>
                        <div class="btn-group">
                            <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
                            <a href="{{ route('register') }}" class="btn btn-outline">Зарегистрироваться</a>
                        </div>
                    @elseif ($isAdmin)
                        <p class="muted mb-1">Администратор управляет статусами и регистрациями команд ниже.</p>
                    @elseif ($team === null)
                        <p class="muted">Вы пока не состоите в команде. Создайте команду или вступите в существующую.</p>
                        <a href="/teams" class="btn btn-primary btn-sm">Перейти к командам</a>
                    @elseif ($isCaptain)
                        <p class="small-text muted">Ваша команда: <strong>{{ $team->name }}</strong> ({{ $teamSize }} чел.).</p>

                        @if ($teamActiveRegistration)
                            @if ($teamActiveRegistration->status === \App\Enums\RegistrationStatus::Confirmed)
                                <div class="alert alert-success">
                                    Команда «{{ $team->name }}» подтверждена на мероприятие ({{ $teamActiveRegistration->participants_count }} чел.).
                                </div>
                            @elseif ($teamActiveRegistration->status === \App\Enums\RegistrationStatus::Waitlisted)
                                <div class="alert alert-warning">
                                    Команда «{{ $team->name }}» находится в листе ожидания (позиция: {{ $waitlistPosition ?? '—' }}, размер команды: {{ $teamActiveRegistration->participants_count }} чел.).
                                </div>
                            @endif

                            @if ($event->status === \App\Enums\EventStatus::RegistrationOpen)
                                <form method="POST" action="/events/{{ $event->id }}/registrations/cancel" data-confirm="Отменить регистрацию команды?">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        {{ $teamActiveRegistration->status === \App\Enums\RegistrationStatus::Waitlisted ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}
                                    </button>
                                </form>
                            @endif
                        @elseif ($event->isRegistrationNotStartedYet())
                            <div class="alert alert-info">
                                Регистрация начнётся {{ \App\Support\DateTimeHelper::format($event->registration_starts_at) }}.
                            </div>
                        @elseif ($event->isRegistrationPeriodActive())
                            @if ($event->freeSeats() >= $teamSize)
                                <form method="POST" action="/events/{{ $event->id }}/registrations">
                                    @csrf
                                    <button type="submit" class="btn btn-primary">Зарегистрировать команду</button>
                                </form>
                            @else
                                <p class="muted small-text">
                                    Недостаточно свободных мест: требуется {{ $teamSize }}, доступно {{ $event->freeSeats() }}. Вы можете встать в лист ожидания.
                                </p>
                                <form method="POST" action="/events/{{ $event->id }}/registrations">
                                    @csrf
                                    <input type="hidden" name="waitlist" value="1">
                                    <button type="submit" class="btn btn-accent">Встать в лист ожидания</button>
                                </form>
                            @endif
                        @else
                            <p class="muted mb-1">Регистрация на это мероприятие сейчас недоступна.</p>
                        @endif
                    @else
                        <p class="small-text muted">Ваша команда: <strong>{{ $team->name }}</strong>. Регистрировать команду может только её капитан.</p>
                        @if ($teamActiveRegistration)
                            <div class="alert alert-info mb-1">
                                Статус регистрации вашей команды: <strong>{{ $teamActiveRegistration->status->label() }}</strong>.
                                @if ($teamActiveRegistration->status === \App\Enums\RegistrationStatus::Confirmed)
                                    {{ $userInSnapshot ? 'Вы включены в состав регистрации.' : 'Вы не входите в снимок состава этой регистрации.' }}
                                @endif
                            </div>
                        @else
                            <p class="muted mb-1">Ваша команда не зарегистрирована на это мероприятие.</p>
                        @endif
                    @endguest
                </section>
            </div>
        </div>

        <section class="card mb-3" aria-labelledby="confirmed-teams-heading">
            <h2 id="confirmed-teams-heading">Подтверждённые команды ({{ $event->confirmedRegistrations->count() }})</h2>
            @if ($event->confirmedRegistrations->isEmpty())
                <p class="muted mb-1">Пока нет подтверждённых команд.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Команда</th>
                                <th>Участников</th>
                                <th>Дата подтверждения</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($event->confirmedRegistrations as $reg)
                                <tr>
                                    <td>
                                        @auth
                                            <a href="/teams/{{ $reg->team_id }}">{{ $reg->team?->name ?? '—' }}</a>
                                        @else
                                            {{ $reg->team?->name ?? '—' }}
                                        @endauth
                                    </td>
                                    <td>{{ $reg->participants_count }}</td>
                                    <td>{{ \App\Support\DateTimeHelper::format($reg->confirmed_at) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($isAdmin)
            <section class="card mb-3" aria-labelledby="admin-status-heading">
                <h2 id="admin-status-heading">Смена статуса мероприятия (администратор)</h2>
                @if (empty($allowedTransitions))
                    <p class="muted mb-1">Для статуса «{{ $event->status->label() }}» дальнейшие переходы не предусмотрены.</p>
                @else
                    <form method="POST" action="{{ route('events.status', $event) }}" class="form-stack">
                        @csrf
                        <div class="grid grid-2">
                            <div class="form-group">
                                <label for="status" class="form-label">Новый статус</label>
                                <select id="status" name="status" required class="form-control">
                                    @foreach ($allowedTransitions as $tr)
                                        <option value="{{ $tr->value }}">{{ $tr->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="status_comment" class="form-label">Комментарий / причина отмены (от 10 симв. при отмене)</label>
                                <input type="text" id="status_comment" name="comment" value="{{ old('comment') }}" class="form-control">
                            </div>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary">Изменить статус</button>
                        </div>
                    </form>
                @endif
            </section>

            <section class="card mb-3" aria-labelledby="admin-regs-heading">
                <h2 id="admin-regs-heading">Все регистрации на мероприятие</h2>
                @if ($allRegistrations->isEmpty())
                    <p class="muted mb-1">Регистраций нет.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Команда</th>
                                    <th>Статус</th>
                                    <th>Кол-во</th>
                                    <th>Участники (снимок)</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($allRegistrations as $reg)
                                    <tr>
                                        <td><a href="/teams/{{ $reg->team_id }}">{{ $reg->team?->name ?? '—' }}</a></td>
                                        <td>
                                            <span class="badge badge-blue">{{ $reg->status->label() }}</span>
                                            @if ($reg->exclusion_reason)
                                                <div class="small-text muted pre-line mt-1">{{ $reg->exclusion_reason }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $reg->participants_count }}</td>
                                        <td>
                                            @if ($reg->participants->isEmpty())
                                                <span class="muted">—</span>
                                            @else
                                                {{ $reg->participants->map(fn ($p) => $p->user?->name)->filter()->implode(', ') }}
                                            @endif
                                        </td>
                                        <td>
                                            @if ($reg->status->isActive() && in_array($event->status, [\App\Enums\EventStatus::RegistrationOpen, \App\Enums\EventStatus::RegistrationClosed], true))
                                                <details>
                                                    <summary class="btn btn-danger btn-sm">Исключить</summary>
                                                    <form method="POST" action="/events/{{ $event->id }}/registrations/{{ $reg->id }}/exclude" class="form-stack mt-1">
                                                        @csrf
                                                        <div class="form-group">
                                                            <label for="exc-{{ $reg->id }}" class="form-label small-text">Причина (от 5 симв.)</label>
                                                            <textarea id="exc-{{ $reg->id }}" name="reason" required minlength="5" class="form-control"></textarea>
                                                        </div>
                                                        <button type="submit" class="btn btn-danger btn-sm">Подтвердить</button>
                                                    </form>
                                                </details>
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

            @if ($event->status === \App\Enums\EventStatus::Completed)
                <section class="card mb-3" aria-labelledby="attendance-heading">
                    <h2 id="attendance-heading">Отметка присутствия участников</h2>
                    @php
                        $confirmedRegs = $allRegistrations->where('status', \App\Enums\RegistrationStatus::Confirmed);
                        $canEditAttendance = $event->canEditAttendance();
                    @endphp
                    @if ($confirmedRegs->isEmpty())
                        <p class="muted mb-1">Нет подтверждённых участников.</p>
                    @else
                        @unless ($canEditAttendance)
                            <div class="alert alert-info">Срок редактирования отметок (7 дней после окончания мероприятия) истёк — доступен только просмотр.</div>
                        @endunless

                        <form method="POST" action="/events/{{ $event->id }}/attendance">
                            @csrf
                            <div class="table-wrap mb-2">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Команда</th>
                                            <th>Участник</th>
                                            <th>Присутствовал</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($confirmedRegs as $reg)
                                            @foreach ($reg->participants as $part)
                                                <tr>
                                                    <td>{{ $reg->team?->name ?? '—' }}</td>
                                                    <td>{{ $part->user?->name ?? '—' }}</td>
                                                    <td>
                                                        @if ($canEditAttendance)
                                                            <label class="choice-item">
                                                                <input type="checkbox" name="attended[]" value="{{ $part->id }}" @checked($part->attended === true)>
                                                                <span>Присутствовал</span>
                                                            </label>
                                                        @else
                                                            @if ($part->attended === true)
                                                                <span class="badge badge-green">Присутствовал</span>
                                                            @elseif ($part->attended === false)
                                                                <span class="badge badge-red">Отсутствовал</span>
                                                            @else
                                                                <span class="badge badge-gray">Не отмечено</span>
                                                            @endif
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($canEditAttendance)
                                <button type="submit" class="btn btn-primary">Сохранить отметки присутствия</button>
                            @endif
                        </form>
                    @endif
                </section>
            @endif

            <section class="card" aria-labelledby="history-status-heading">
                <h2 id="history-status-heading">История смены статусов</h2>
                @if ($statusHistories->isEmpty())
                    <p class="muted mb-1">История переходов пока пуста.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Дата и время</th>
                                    <th>Исполнитель</th>
                                    <th>Из статуса</th>
                                    <th>В статус</th>
                                    <th>Комментарий</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($statusHistories as $hist)
                                    <tr>
                                        <td>{{ \App\Support\DateTimeHelper::format($hist->created_at) }}</td>
                                        <td>{{ $hist->is_system ? 'Система' : ($hist->actor?->name ?? '—') }}</td>
                                        <td>{{ $hist->from_status?->label() ?? '—' }}</td>
                                        <td><strong>{{ $hist->to_status->label() }}</strong></td>
                                        <td><span class="pre-line">{{ $hist->comment ?: '—' }}</span></td>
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
