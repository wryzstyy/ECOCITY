@extends('layouts.app')

@section('title', '404 — Страница не найдена | EcoCity')
@section('meta_description', 'Запрашиваемая страница не найдена на сайте EcoCity.')

@section('content')
    <div class="container">
        <div class="card error-page">
            <div class="error-code">404</div>
            <h1>Страница не найдена</h1>
            <p class="muted">{{ $exception?->getMessage() ?: 'Запрашиваемая страница или запись не существует либо была удалена.' }}</p>
            <a href="/" class="btn btn-primary">Вернуться на главную</a>
        </div>
    </div>
@endsection
