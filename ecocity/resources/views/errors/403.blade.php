@extends('layouts.app')

@section('title', '403 — Доступ запрещён | EcoCity')
@section('meta_description', 'У вас недостаточно прав для просмотра запрашиваемой страницы.')

@section('content')
    <div class="container">
        <div class="card error-page">
            <div class="error-code">403</div>
            <h1>Доступ запрещён</h1>
            <p class="muted">У вас нет прав для выполнения этого действия или просмотра данной страницы.</p>
            <a href="/" class="btn btn-primary">Вернуться на главную</a>
        </div>
    </div>
@endsection
