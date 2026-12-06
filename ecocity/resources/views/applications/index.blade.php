@extends('layouts.app')

@section('title', 'Заявки волонтёров | EcoCity')
@section('meta_description', 'Рассмотрение предварительных заявок волонтёров администратором EcoCity.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Заявки волонтёров</h1>
                <p class="muted">Одобрение или отклонение предварительных анкет новых волонтёров.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('applications.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="status" class="form-label">Статус</label>
                <select id="status" name="status" class="form-control">
                    <option value="pending" @selected($currentStatus === 'pending')>На рассмотрении</option>
                    <option value="approved" @selected($currentStatus === 'approved')>Одобрена</option>
                    <option value="rejected" @selected($currentStatus === 'rejected')>Отклонена</option>
                    <option value="all" @selected($currentStatus === 'all')>Все статусы</option>
                </select>
            </div>

            <div class="form-group">
                <label for="q" class="form-label">Поиск (имя или email)</label>
                <input type="search" id="q" name="q" value="{{ $search }}" placeholder="Имя или email..." class="form-control">
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="{{ route('applications.index') }}" class="btn btn-secondary">Сбросить</a>
            </div>
        </form>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if ($applications->isEmpty())
            <div class="card">
                <p class="muted mb-1">Заявки по выбранным параметрам не найдены.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Заявитель</th>
                            <th>Контакты</th>
                            <th>Формат / команда</th>
                            <th>Направление и время</th>
                            <th>Статус</th>
                            <th>Дата подачи</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($applications as $app)
                            <tr>
                                <td>#{{ $app->id }}</td>
                                <td>
                                    <strong>{{ $app->full_name }}</strong>
                                    @if ($app->comment)
                                        <div class="small-text muted pre-line mt-1">{{ $app->comment }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $app->email }}</div>
                                    <div class="small-text muted">{{ $app->formattedPhone() }}</div>
                                </td>
                                <td>
                                    <div>{{ $app->participation_format->label() }}</div>
                                    @if ($app->team_name)
                                        <div class="small-text"><strong>Команда:</strong> {{ $app->team_name }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $app->direction?->name ?? '—' }}</div>
                                    <div class="small-text muted">{{ implode(', ', $app->preferredTimeLabels()) }}</div>
                                </td>
                                <td>
                                    @if ($app->status === \App\Enums\VolunteerApplicationStatus::Pending)
                                        <span class="badge badge-yellow">{{ $app->status->label() }}</span>
                                    @elseif ($app->status === \App\Enums\VolunteerApplicationStatus::Approved)
                                        <span class="badge badge-green">{{ $app->status->label() }}</span>
                                        @if ($app->reviewer)
                                            <div class="small-text muted mt-1">{{ $app->reviewer->name }}</div>
                                        @endif
                                    @else
                                        <span class="badge badge-red">{{ $app->status->label() }}</span>
                                        @if ($app->rejection_reason)
                                            <div class="small-text muted pre-line mt-1">Причина: {{ $app->rejection_reason }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ \App\Support\DateTimeHelper::format($app->created_at) }}</td>
                                <td>
                                    @if ($app->status === \App\Enums\VolunteerApplicationStatus::Pending)
                                        <div class="form-stack">
                                            <form method="POST" action="{{ route('applications.approve', $app) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Одобрить</button>
                                            </form>

                                            <details>
                                                <summary class="btn btn-danger btn-sm">Отклонить</summary>
                                                <form method="POST" action="{{ route('applications.reject', $app) }}" class="form-stack mt-1">
                                                    @csrf
                                                    <div class="form-group">
                                                        <label for="reason-{{ $app->id }}" class="form-label small-text">Причина (от 10 симв.)</label>
                                                        <textarea id="reason-{{ $app->id }}" name="reason" required minlength="10" class="form-control"></textarea>
                                                    </div>
                                                    <button type="submit" class="btn btn-danger btn-sm">Подтвердить отказ</button>
                                                </form>
                                            </details>
                                        </div>
                                    @else
                                        <span class="muted small-text">Рассмотрена {{ \App\Support\DateTimeHelper::format($app->reviewed_at) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $applications->links() }}
        @endif
    </div>
@endsection
