@extends('layouts.app')

@section('title', 'Журнал аудита | EcoCity')
@section('meta_description', 'Неизменяемый журнал действий пользователей и администраторов платформы EcoCity.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Журнал аудита</h1>
                <p class="muted">Все ключевые действия в системе фиксируются автоматически. Записи журнала нельзя изменить или удалить.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('audit.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="user" class="form-label">Пользователь</label>
                <select id="user" name="user" class="form-control">
                    <option value="">Все</option>
                    <option value="system" @selected($filters['user'] === 'system')>Система</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected($filters['user'] === (string) $u->id)>
                            {{ $u->name }} ({{ $u->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="subject_type" class="form-label">Тип объекта</label>
                <select id="subject_type" name="subject_type" class="form-control">
                    <option value="">Все типы</option>
                    @foreach ($subjectTypes as $type)
                        <option value="{{ $type }}" @selected($filters['subject_type'] === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="action" class="form-label">Действие</label>
                <input type="search" id="action" name="action" value="{{ $filters['action'] }}" placeholder="Например: event.status_changed" class="form-control">
            </div>

            <div class="form-group">
                <label for="date_from" class="form-label">Период с</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="date_to" class="form-label">Период по</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="{{ route('audit.index') }}" class="btn btn-secondary">Сбросить</a>
            </div>
        </form>

        @if ($logs->isEmpty())
            <div class="card">
                <p class="muted mb-1">Записи журнала аудита по выбранным фильтрам не найдены.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Дата и время</th>
                            <th>Пользователь</th>
                            <th>Действие</th>
                            <th>Объект</th>
                            <th>Старые значения</th>
                            <th>Новые значения</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>{{ \App\Support\DateTimeHelper::format($log->created_at) }}</td>
                                <td>
                                    @if ($log->is_system)
                                        <span class="badge badge-blue">Система</span>
                                    @elseif ($log->user)
                                        <strong>{{ $log->user->name }}</strong>
                                        <div class="small-text muted">{{ $log->user->email }}</div>
                                    @else
                                        <span class="muted">Гость</span>
                                    @endif
                                </td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>
                                    @if ($log->subject_type)
                                        {{ $log->subject_type }}@if($log->subject_id) #{{ $log->subject_id }}@endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($log->old_values)
                                        <pre class="json-box">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->new_values)
                                        <pre class="json-box">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        @endif
    </div>
@endsection
