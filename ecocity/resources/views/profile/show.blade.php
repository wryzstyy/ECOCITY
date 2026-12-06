@extends('layouts.app')

@section('title', 'Профиль | EcoCity')
@section('meta_description', 'Личный профиль пользователя, редактирование данных и история участия в мероприятиях EcoCity.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Профиль пользователя</h1>
                <p class="muted">Управление личными данными и просмотр истории участия в мероприятиях.</p>
            </div>
            <a href="{{ route('profile.password') }}" class="btn btn-outline">Сменить пароль</a>
        </div>

        <div class="grid grid-2">
            <section class="card" aria-labelledby="profile-info-heading">
                <h2 id="profile-info-heading">Личные данные</h2>
                <ul class="meta-list">
                    <li><strong>Имя:</strong> {{ $user->name }}</li>
                    <li><strong>Телефон:</strong> {{ $user->formattedPhone() }}</li>
                    <li><strong>Эл. почта:</strong> {{ $user->email }}</li>
                    <li><strong>Роль:</strong> {{ $user->role->label() }}</li>
                    <li><strong>Дата регистрации:</strong> {{ \App\Support\DateTimeHelper::format($user->created_at) }}</li>
                    <li>
                        <strong>Текущая команда:</strong>
                        @if ($user->activeMembership && $user->activeMembership->team)
                            <a href="/teams/{{ $user->activeMembership->team->id }}">{{ $user->activeMembership->team->name }}</a>
                            @if ($user->activeMembership->is_captain)
                                <span class="badge badge-green">Капитан</span>
                            @endif
                        @else
                            <span class="muted">Не состоит в команде</span>
                        @endif
                    </li>
                </ul>

                @if ($user->volunteerApplication)
                    <div class="mt-2">
                        <h3>Предпочтения из заявки волонтёра</h3>
                        <ul class="meta-list">
                            <li><strong>Направление:</strong> {{ $user->volunteerApplication->direction?->name ?? '—' }}</li>
                            <li><strong>Формат участия:</strong> {{ $user->volunteerApplication->participation_format->label() }}</li>
                            <li><strong>Удобное время:</strong> {{ implode(', ', $user->volunteerApplication->preferredTimeLabels()) }}</li>
                            @if ($user->volunteerApplication->comment)
                                <li><strong>Комментарий:</strong> <span class="pre-line">{{ $user->volunteerApplication->comment }}</span></li>
                            @endif
                        </ul>
                    </div>
                @endif
            </section>

            <section class="card" aria-labelledby="profile-edit-heading">
                <h2 id="profile-edit-heading">Редактирование профиля</h2>

                <form method="POST" action="{{ route('profile.update') }}" class="form-stack" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="name" class="form-label">Имя и фамилия <span class="required-mark">*</span></label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="form-control @error('name') form-control--error @enderror"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        >
                        @error('name')
                            <div id="name-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Номер телефона <span class="required-mark">*</span></label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="{{ old('phone', $user->formattedPhone()) }}"
                            required
                            class="form-control @error('phone') form-control--error @enderror"
                            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                        >
                        @error('phone')
                            <div id="phone-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Электронная почта <span class="required-mark">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            class="form-control @error('email') form-control--error @enderror"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <div id="email-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                </form>
            </section>
        </div>

        <section class="card mt-3" aria-labelledby="my-events-heading">
            <h2 id="my-events-heading">Мои мероприятия</h2>

            <h3>Предстоящие мероприятия</h3>
            @if ($upcomingParticipations->isEmpty())
                <p class="muted">Нет предстоящих мероприятий с подтверждённой регистрацией.</p>
            @else
                <div class="table-wrap mb-3">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Мероприятие</th>
                                <th>Дата и время</th>
                                <th>Команда</th>
                                <th>Статус мероприятия</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($upcomingParticipations as $part)
                                @php $ev = $part->registration->event; @endphp
                                <tr>
                                    <td><a href="/events/{{ $ev->id }}">{{ $ev->title }}</a></td>
                                    <td>{{ \App\Support\DateTimeHelper::format($ev->starts_at) }}</td>
                                    <td>{{ $part->registration->team?->name ?? '—' }}</td>
                                    <td><span class="badge badge-green">{{ $ev->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <h3>История участия</h3>
            @if ($pastParticipations->isEmpty())
                <p class="muted">Завершённых мероприятий в истории участия пока нет.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Мероприятие</th>
                                <th>Дата проведения</th>
                                <th>Команда</th>
                                <th>Присутствие</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pastParticipations as $part)
                                @php $ev = $part->registration->event; @endphp
                                <tr>
                                    <td><a href="/events/{{ $ev->id }}">{{ $ev->title }}</a></td>
                                    <td>{{ \App\Support\DateTimeHelper::format($ev->starts_at) }}</td>
                                    <td>{{ $part->registration->team?->name ?? '—' }}</td>
                                    <td>
                                        @if ($part->attended === true)
                                            <span class="badge badge-green">Присутствовал</span>
                                        @elseif ($part->attended === false)
                                            <span class="badge badge-red">Отсутствовал</span>
                                        @else
                                            <span class="badge badge-gray">Не отмечено</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
