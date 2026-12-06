@extends('layouts.app')

@section('title', 'Заявка принята | EcoCity')
@section('meta_description', 'Ваша предварительная заявка волонтёра EcoCity успешно принята.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Заявка принята!</h1>
            @if ($applicationNumber)
                <p>Спасибо за отклик! Вашей предварительной заявке волонтёра присвоен номер <strong>№{{ $applicationNumber }}</strong>.</p>
            @else
                <p>Спасибо за отклик! Ваша предварительная заявка волонтёра успешно отправлена.</p>
            @endif
            <p class="muted">Администратор EcoCity рассмотрит заявку и направит решение на указанную электронную почту.</p>
            <div class="btn-group mt-2">
                <a href="/" class="btn btn-primary">На главную</a>
                <a href="/events" class="btn btn-secondary">Посмотреть мероприятия</a>
            </div>
        </div>
    </div>
@endsection
