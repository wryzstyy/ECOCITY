@extends('layouts.app')

@section('title', 'EcoCity — Платформа волонтёрских экологических мероприятий')
@section('meta_description', 'EcoCity — единая платформа волонтёрских экологических мероприятий по уборке и озеленению города.')

@section('content')
    <div class="container">
        <div class="card">
            <h1>EcoCity — сделаем наш город чище вместе</h1>
            <p class="muted">Базовая версия платформы с регистрацией, входом и личным профилем волонтёра.</p>
            <div class="btn-group">
                @guest
                    <a href="{{ route('register') }}" class="btn btn-primary">Регистрация</a>
                    <a href="{{ route('login') }}" class="btn btn-secondary">Вход</a>
                @else
                    <a href="{{ route('profile.show') }}" class="btn btn-primary">Перейти в профиль</a>
                @endguest
            </div>
        </div>
    </div>
@endsection
