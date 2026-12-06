@extends('layouts.app')

@section('title', 'Отчёты и аналитика | EcoCity')
@section('meta_description', 'Сводные отчёты по направлениям, топ-10 волонтёров и выгрузка отчётов по мероприятиям в CSV.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Отчёты и аналитика</h1>
                <p class="muted">Сводные показатели по направлениям деятельности, рейтинг активных волонтёров и детализация по мероприятиям.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="date_from" class="form-label">Период проведения с</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="date_to" class="form-label">Период проведения по</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Сформировать</button>
                <a href="{{ route('reports.index') }}" class="btn btn-secondary">За всё время</a>
            </div>
        </form>

        <section class="card mb-3" aria-labelledby="summary-heading">
            <h2 id="summary-heading">Сводный отчёт по направлениям</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Направление</th>
                            <th>Черновик</th>
                            <th>Рег. открыта</th>
                            <th>Рег. закрыта</th>
                            <th>Завершено</th>
                            <th>Отменено</th>
                            <th>Уник. команд</th>
                            <th>Уник. участников</th>
                            <th>Ср. заполняемость</th>
                            <th>Присутствие</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary as $row)
                            <tr>
                                <td><strong>{{ $row['direction']->name }}</strong></td>
                                <td>{{ $row['status_counts']['draft'] }}</td>
                                <td>{{ $row['status_counts']['registration_open'] }}</td>
                                <td>{{ $row['status_counts']['registration_closed'] }}</td>
                                <td>{{ $row['status_counts']['completed'] }}</td>
                                <td>{{ $row['status_counts']['cancelled'] }}</td>
                                <td>{{ $row['unique_teams'] }}</td>
                                <td>{{ $row['unique_participants'] }}</td>
                                <td>{{ number_format($row['avg_occupancy'], 1, ',', ' ') }}%</td>
                                <td>
                                    @if ($row['attendance_rate'] !== null)
                                        {{ number_format($row['attendance_rate'], 1, ',', ' ') }}%
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card mb-3" aria-labelledby="top-volunteers-heading">
            <h2 id="top-volunteers-heading">Топ-10 волонтёров за период</h2>
            @if ($topVolunteers->isEmpty())
                <p class="muted mb-1">За выбранный период нет подтверждённых посещений завершённых мероприятий.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Волонтёр</th>
                                <th>Эл. почта</th>
                                <th>Посещено мероприятий</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($topVolunteers as $index => $vol)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><strong>{{ $vol->name }}</strong></td>
                                    <td>{{ $vol->email }}</td>
                                    <td><span class="badge badge-green">{{ $vol->attended_events_count }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card" aria-labelledby="event-reports-heading">
            <h2 id="event-reports-heading">Отчёты по мероприятиям</h2>
            @if ($events->isEmpty())
                <p class="muted mb-1">Мероприятия за выбранный период не найдены.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Мероприятие</th>
                                <th>Направление</th>
                                <th>Дата проведения</th>
                                <th>Статус</th>
                                <th>Занято / Лимит</th>
                                <th>Отчёт и экспорт</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($events as $ev)
                                <tr>
                                    <td><a href="{{ route('events.show', $ev) }}">{{ $ev->title }}</a></td>
                                    <td>{{ $ev->direction?->name ?? '—' }}</td>
                                    <td>{{ \App\Support\DateTimeHelper::format($ev->starts_at) }}</td>
                                    <td><span class="badge badge-blue">{{ $ev->status->label() }}</span></td>
                                    <td>{{ $ev->occupiedSeats() }} / {{ $ev->max_participants }}</td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="{{ route('reports.events.show', $ev) }}" class="btn btn-outline btn-sm">Отчёт</a>
                                            <a href="{{ route('reports.events.csv', $ev) }}" class="btn btn-secondary btn-sm">CSV</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $events->links() }}
            @endif
        </section>
    </div>
@endsection
