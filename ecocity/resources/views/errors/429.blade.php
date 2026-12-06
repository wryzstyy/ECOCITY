@extends('layouts.app')

@section('title', '429 — Слишком много запросов | EcoCity')
@section('meta_description', 'Превышено ограничение частоты запросов. Попробуйте немного позже.')

@section('content')
    <div class="container">
        <div class="card error-page">
            <div class="error-code">429</div>
            <h1>Слишком много запросов</h1>
            <p class="muted">Вы превысили допустимое количество обращений за короткий промежуток времени. Пожалуйста, подождите и повторите попытку.</p>
            <a href="/" class="btn btn-primary">Вернуться на главную</a>
        </div>
    </div>
@endsection
