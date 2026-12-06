@extends('layouts.app')

@section('title', '419 — Страница устарела | EcoCity')
@section('meta_description', 'Срок действия формы истёк. Обновите страницу и повторите попытку.')

@section('content')
    <div class="container">
        <div class="card error-page">
            <div class="error-code">419</div>
            <h1>Срок действия сессии истёк</h1>
            <p class="muted">Токен безопасности формы устарел. Пожалуйста, вернитесь назад, обновите страницу и отправьте форму повторно.</p>
            <a href="/" class="btn btn-primary">Вернуться на главную</a>
        </div>
    </div>
@endsection
