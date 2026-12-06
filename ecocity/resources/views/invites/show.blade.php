@extends('layouts.app')

@section('title', 'Приглашение в команду «' . $team->name . '» | EcoCity')
@section('meta_description', 'Приглашение вступить в волонтёрскую команду «' . $team->name . '» на платформе EcoCity.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Приглашение в команду</h1>
            <h2>{{ $team->name }}</h2>

            @if ($team->description)
                <p class="muted pre-line">{{ $team->description }}</p>
            @endif

            <ul class="meta-list">
                <li><strong>Капитан:</strong> {{ $team->captainMembership?->user?->name ?? '—' }}</li>
                <li><strong>Участников:</strong> {{ $team->active_memberships_count }} из {{ $maxTeamSize }}</li>
                <li><strong>Действует до:</strong> {{ \App\Support\DateTimeHelper::format($invitation->expires_at) }}</li>
            </ul>

            @guest
                <p>Чтобы принять приглашение и вступить в команду, войдите в учётную запись или зарегистрируйтесь — после этого вы автоматически вернётесь на эту страницу.</p>
                <div class="btn-group mt-2">
                    <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
                    <a href="{{ route('register') }}" class="btn btn-outline">Зарегистрироваться</a>
                </div>
            @else
                <form method="POST" action="{{ route('invites.accept', ['token' => $token]) }}" class="mt-2">
                    @csrf
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">Подтвердить вступление в команду</button>
                        <a href="{{ route('teams.index') }}" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            @endguest
        </div>
    </div>
@endsection
