@extends('layouts.app')

@section('title', 'Отчёт по мероприятию: ' . $event->title . ' | EcoCity')
@section('meta_description', 'Подробный отчёт по мероприятию «' . $event->title . '»: команды, снимок участников и отметки присутствия.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Отчёт: {{ $event->title }}</h1>
                <p class="muted">
                    {{ $event->direction?->name }} · {{ \App\Support\DateTimeHelper::format($event->starts_at) }} · Статус: {{ $event->status->label() }}
                </p>
            </div>
            <div class="btn-group">
                <a href="{{ route('reports.events.csv', $event) }}" class="btn btn-primary">Экспорт в CSV</a>
                <a href="{{ route('reports.index') }}" class="btn btn-secondary">К сводным отчётам</a>
            </div>
        </div>

        <div class="grid grid-4 mb-3">
            <div class="stat-card">
                <div class="stat-value">{{ $total_teams }}</div>
                <div class="stat-label">подтверждённых команд</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $total_participants }}</div>
                <div class="stat-label">участников в снимке</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $present_count }}</div>
                <div class="stat-label">присутствовали</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $attendance_rate !== null ? number_format($attendance_rate, 1, ',', ' ') . '%' : '—' }}</div>
                <div class="stat-label">процент присутствия</div>
            </div>
        </div>

        <section class="card" aria-labelledby="snapshot-table-heading">
            <h2 id="snapshot-table-heading">Участники из снимка регистраций</h2>
            @if ($registrations->isEmpty())
                <p class="muted mb-1">Нет подтверждённых регистраций на это мероприятие.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Команда</th>
                                <th>Участник</th>
                                <th>Эл. почта</th>
                                <th>Телефон</th>
                                <th>Присутствие</th>
                                <th>Отмечено</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($registrations as $reg)
                                @foreach ($reg->participants as $part)
                                    <tr>
                                        <td>{{ $reg->team?->name ?? '—' }}</td>
                                        <td><strong>{{ $part->user?->name ?? '—' }}</strong></td>
                                        <td>{{ $part->user?->email ?? '—' }}</td>
                                        <td>{{ $part->user?->formattedPhone() ?? '—' }}</td>
                                        <td>
                                            @if ($part->attended === true)
                                                <span class="badge badge-green">Присутствовал</span>
                                            @elseif ($part->attended === false)
                                                <span class="badge badge-red">Отсутствовал</span>
                                            @else
                                                <span class="badge badge-gray">Не отмечено</span>
                                            @endif
                                        </td>
                                        <td>{{ \App\Support\DateTimeHelper::format($part->attendance_marked_at) ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
