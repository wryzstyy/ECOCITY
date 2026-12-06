@extends('layouts.app')

@section('title', 'Регистрация | EcoCity')
@section('meta_description', 'Создайте учётную запись волонтёра EcoCity, чтобы создавать команды и участвовать в экологических мероприятиях.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Регистрация</h1>
            <p class="muted">Создайте учётную запись, чтобы присоединиться к волонтёрскому движению EcoCity.</p>

            <form method="POST" action="{{ route('register.store') }}" class="form-stack" novalidate>
                @csrf

                <div class="form-group">
                    <label for="name" class="form-label">Имя и фамилия <span class="required-mark">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autocomplete="name"
                        placeholder="Например: Айгерим Садыкова"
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
                        value="{{ old('phone') }}"
                        required
                        autocomplete="tel"
                        placeholder="+7 (701) 123-45-67"
                        class="form-control @error('phone') form-control--error @enderror"
                        @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                    >
                    <div class="form-hint">Поддерживаются форматы +7 (701) 123-45-67, 87011234567, +77011234567.</div>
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
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="name@example.com"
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
                    <label for="password_confirmation" class="form-label">Подтверждение пароля <span class="required-mark">*</span></label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="form-control"
                    >
                </div>

                <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
            </form>

            <p class="mt-2 mb-1 small-text muted">
                Уже есть учётная запись? <a href="{{ route('login') }}">Войти</a>
            </p>
        </div>
    </div>
@endsection
