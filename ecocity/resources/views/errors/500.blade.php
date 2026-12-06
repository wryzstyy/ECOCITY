@extends('layouts.app')

@section('title', '500 — Ошибка сервера | EcoCity')
@section('meta_description', 'Произошла внутренняя ошибка сервера. Мы уже работаем над её устранением.')

@section('content')
    <div class="container">
        <div class="card error-page">
            <div class="error-code">500</div>
            <h1>Внутренняя ошибка сервера</h1>
            <p class="muted">При обработке вашего запроса произошла непредвиденная ошибка. Попробуйте обновить страницу чуть позже.</p>
            <a href="/" class="btn btn-primary">Вернуться на главную</a>
        </div>
    </div>
@endsection
