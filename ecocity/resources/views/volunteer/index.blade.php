@extends('layouts.app')

@section('title', 'Как стать волонтёром | EcoCity')
@section('meta_description', 'Узнайте, как стать волонтёром EcoCity за 5 шагов и подайте предварительную заявку на участие в экологических мероприятиях.')
@section('canonical', url('/volunteer'))

@section('og_tags')
    <meta property="og:title" content="Как стать волонтёром EcoCity">
    <meta property="og:description" content="Пошаговая инструкция и форма предварительной заявки волонтёра EcoCity.">
    <meta property="og:image" content="{{ asset('images/volunteer.jpg') }}">
    <meta property="og:url" content="{{ url('/volunteer') }}">
    <meta property="og:type" content="website">
@endsection

@section('content')
    <div class="container">
        <h1>Как стать волонтёром</h1>
        <p class="muted">Присоединиться к волонтёрскому сообществу EcoCity просто — достаточно выполнить пять шагов.</p>

        <section class="mb-3" aria-labelledby="steps-heading">
            <h2 id="steps-heading">Инструкция для волонтёров</h2>
            <ol class="step-list">
                <li class="step-item">
                    <span class="step-num">1</span>
                    <div>
                        <strong>Ознакомиться с деятельностью EcoCity</strong>
                        <p class="muted mb-1">Изучите наши направления работы, принципы и формат проведения городских экологических акций.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-num">2</span>
                    <div>
                        <strong>Подать предварительную заявку на вступление в сообщество волонтёров</strong>
                        <p class="muted mb-1">Заполните форму ниже или сразу <a href="/register">зарегистрируйтесь на платформе</a>.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-num">3</span>
                    <div>
                        <strong>Создать команду или присоединиться к существующей</strong>
                        <p class="muted mb-1">Участие в мероприятиях проходит в составе команд — соберите друзей, коллег или подайте заявку в открытую команду.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-num">4</span>
                    <div>
                        <strong>Выбрать подходящее экологическое мероприятие</strong>
                        <p class="muted mb-1">Ознакомьтесь с календарём акций и зарегистрируйте команду через её капитана.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-num">5</span>
                    <div>
                        <strong>Принять участие в мероприятии в составе команды</strong>
                        <p class="muted mb-1">На месте мы проведём инструктаж и обеспечим всех участников перчатками, мешками и инвентарём.</p>
                    </div>
                </li>
            </ol>
        </section>

        <section class="card" aria-labelledby="volunteer-form-heading">
            <h2 id="volunteer-form-heading">Предварительная заявка волонтёра</h2>

            @auth
                <div class="alert alert-info">
                    Вы уже являетесь участником сообщества EcoCity. Вы можете перейти к командам и мероприятиям прямо сейчас.
                </div>
                <a href="/teams" class="btn btn-primary">Перейти к командам</a>
            @else
                <p class="muted small-text">Поля, отмеченные звёздочкой (<span class="required-mark">*</span>), обязательны для заполнения.</p>

                @if (session('existing_user_login_hint'))
                    <div class="alert alert-warning">
                        Учётная запись с этой электронной почтой уже существует. <a href="{{ route('login') }}">Перейти на страницу входа</a>.
                    </div>
                @endif

                <form method="POST" action="{{ route('volunteer.store') }}" class="form-stack" novalidate>
                    @csrf

                    <div class="honeypot-field" aria-hidden="true">
                        <label for="website">Ваш сайт</label>
                        <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="full_name" class="form-label">Имя и фамилия <span class="required-mark">*</span></label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="{{ old('full_name') }}"
                                required
                                placeholder="Например: Айгерим Садыкова"
                                class="form-control @error('full_name') form-control--error @enderror"
                                @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror
                            >
                            @error('full_name')
                                <div id="full_name-error" class="form-error">{{ $message }}</div>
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
                                placeholder="name@example.com"
                                class="form-control @error('email') form-control--error @enderror"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                            >
                            @error('email')
                                <div id="email-error" class="form-error">
                                    {{ $message }}
                                    @if (session('existing_user_login_hint'))
                                        <a href="{{ route('login') }}">Войти</a>
                                    @endif
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="phone" class="form-label">Номер телефона <span class="required-mark">*</span></label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="{{ old('phone') }}"
                                required
                                placeholder="+7 (701) 123-45-67"
                                class="form-control @error('phone') form-control--error @enderror"
                                @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                            >
                            @error('phone')
                                <div id="phone-error" class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="direction_id" class="form-label">Предпочтительное направление <span class="required-mark">*</span></label>
                            <select
                                id="direction_id"
                                name="direction_id"
                                required
                                class="form-control @error('direction_id') form-control--error @enderror"
                                @error('direction_id') aria-invalid="true" aria-describedby="direction_id-error" @enderror
                            >
                                <option value="">— Выберите направление —</option>
                                @foreach ($directions as $direction)
                                    <option value="{{ $direction->id }}" @selected((string) old('direction_id') === (string) $direction->id)>
                                        {{ $direction->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('direction_id')
                                <div id="direction_id-error" class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <fieldset class="form-fieldset">
                        <legend>Формат участия <span class="required-mark">*</span></legend>
                        <div class="choice-list">
                            <label class="choice-item">
                                <input
                                    type="radio"
                                    name="participation_format"
                                    value="individual"
                                    required
                                    @checked(old('participation_format', 'individual') === 'individual')
                                >
                                <span>Индивидуальное участие</span>
                            </label>
                            <label class="choice-item">
                                <input
                                    type="radio"
                                    name="participation_format"
                                    value="team"
                                    required
                                    @checked(old('participation_format') === 'team')
                                >
                                <span>Участие в составе команды</span>
                            </label>
                        </div>
                        @error('participation_format')
                            <div id="participation_format-error" class="form-error mt-1">{{ $message }}</div>
                        @enderror
                    </fieldset>

                    <div class="form-group">
                        <label for="team_name" class="form-label">Название команды</label>
                        <input
                            type="text"
                            id="team_name"
                            name="team_name"
                            value="{{ old('team_name') }}"
                            placeholder="Заполните, если выбран формат «Участие в составе команды»"
                            class="form-control @error('team_name') form-control--error @enderror"
                            @error('team_name') aria-invalid="true" aria-describedby="team_name-error" @enderror
                        >
                        <div class="form-hint">Обязательно только при формате «Участие в составе команды». При индивидуальном формате не сохраняется.</div>
                        @error('team_name')
                            <div id="team_name-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <fieldset class="form-fieldset">
                        <legend>Удобное время для участия <span class="required-mark">*</span></legend>
                        @php $oldTimes = (array) old('preferred_times', []); @endphp
                        <div class="choice-list">
                            @foreach ($preferredTimeOptions as $key => $label)
                                <label class="choice-item">
                                    <input
                                        type="checkbox"
                                        name="preferred_times[]"
                                        value="{{ $key }}"
                                        @checked(in_array($key, $oldTimes, true))
                                    >
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('preferred_times')
                            <div id="preferred_times-error" class="form-error mt-1">{{ $message }}</div>
                        @enderror
                    </fieldset>

                    <div class="form-group">
                        <label for="comment" class="form-label">Комментарий</label>
                        <textarea
                            id="comment"
                            name="comment"
                            maxlength="1000"
                            placeholder="Расскажите о своём опыте или пожеланиях (необязательно, до 1000 символов)"
                            class="form-control @error('comment') form-control--error @enderror"
                            @error('comment') aria-invalid="true" aria-describedby="comment-error" @enderror
                        >{{ old('comment') }}</textarea>
                        @error('comment')
                            <div id="comment-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="choice-item">
                            <input
                                type="checkbox"
                                name="consent"
                                value="1"
                                required
                                @checked(old('consent'))
                                @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror
                            >
                            <span>Я даю согласие на обработку персональных данных <span class="required-mark">*</span></span>
                        </label>
                        @error('consent')
                            <div id="consent-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary">Отправить заявку</button>
                    </div>
                </form>
            @endauth
        </section>
    </div>
@endsection
