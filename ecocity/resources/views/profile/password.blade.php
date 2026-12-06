@extends('layouts.app')

@section('title', 'Смена пароля | EcoCity')
@section('meta_description', 'Изменение пароля учётной записи EcoCity.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Смена пароля</h1>
            @if ($user->must_change_password)
                <div class="alert alert-warning">
                    Ваша учётная запись создана из заявки волонтёра с временным паролем. Для доступа к остальным разделам задайте новый постоянный пароль.
                </div>
            @else
                <p class="muted">После смены пароля все другие активные сессии будут завершены.</p>
            @endif

            <form method="POST" action="{{ route('profile.password.update') }}" class="form-stack" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="current_password" class="form-label">Текущий пароль <span class="required-mark">*</span></label>
                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        class="form-control @error('current_password') form-control--error @enderror"
                        @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                    >
                    @error('current_password')
                        <div id="current-password-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Новый пароль <span class="required-mark">*</span></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        class="form-control @error('password') form-control--error @enderror"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    <div class="form-hint">Не менее 8 символов, минимум одна буква и одна цифра.</div>
                    @error('password')
                        <div id="password-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Подтверждение нового пароля <span class="required-mark">*</span></label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="form-control"
                    >
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Обновить пароль</button>
                    @unless ($user->must_change_password)
                        <a href="{{ route('profile.show') }}" class="btn btn-secondary">Отмена</a>
                    @endunless
                </div>
            </form>
        </div>
    </div>
@endsection
