@extends('layouts.app')

@section('title', 'Вход | EcoCity')
@section('meta_description', 'Вход в личный кабинет волонтёра или администратора EcoCity.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Вход в систему</h1>
            <p class="muted">Введите электронную почту и пароль для доступа к платформе EcoCity.</p>

            <form method="POST" action="{{ route('login.store') }}" class="form-stack" novalidate>
                @csrf

                <div class="form-group">
                    <label for="email" class="form-label">Электронная почта <span class="required-mark">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        class="form-control @error('email') form-control--error @enderror"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <div id="email-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Пароль <span class="required-mark">*</span></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="form-control @error('password') form-control--error @enderror"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <div id="password-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <label class="choice-item">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Запомнить меня</span>
                </label>

                <button type="submit" class="btn btn-primary">Войти</button>
            </form>

            <p class="mt-2 mb-1 small-text muted">
                Ещё нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a>
            </p>
        </div>
    </div>
@endsection
