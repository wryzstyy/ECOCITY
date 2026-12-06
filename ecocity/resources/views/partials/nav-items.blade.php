@php
    $user = $navUser ?? auth()->user();
    $isHome = request()->is('/');
    $isAbout = request()->is('about');
    $isEvents = request()->is('events') || request()->is('events/*');
    $isVolunteer = request()->is('volunteer') || request()->is('volunteer/*');
    $isTeamsList = request()->is('teams') || request()->is('teams/new');
    $isMyTeam = isset($navTeam) && $navTeam !== null && (request()->is('teams/' . $navTeam->id) || request()->is('teams/' . $navTeam->id . '/*'));
    $isTeamsAny = (request()->is('teams') || request()->is('teams/*')) && ! $isMyTeam;
    $isUsers = request()->is('users') || request()->is('users/*');
    $isApplications = request()->is('applications') || request()->is('applications/*');
    $isReports = request()->is('reports') || request()->is('reports/*');
    $isAudit = request()->is('audit') || request()->is('audit/*');
    $isNotifications = request()->is('notifications') || request()->is('notifications/*');
    $isProfile = request()->is('profile') || request()->is('profile/*');
    $isLogin = request()->is('login');
    $isRegister = request()->is('register');
@endphp

<a href="/" class="nav-link" @if($isHome) aria-current="page" @endif>Главная</a>
<a href="/about" class="nav-link" @if($isAbout) aria-current="page" @endif>О компании</a>
<a href="/events" class="nav-link" @if($isEvents) aria-current="page" @endif>Мероприятия</a>

@if ($user === null)
    <a href="/volunteer" class="nav-link" @if($isVolunteer) aria-current="page" @endif>Как стать волонтёром</a>
    <a href="/login" class="nav-link" @if($isLogin) aria-current="page" @endif>Вход</a>
    <a href="/register" class="nav-link" @if($isRegister) aria-current="page" @endif>Регистрация</a>
@elseif ($user->isAdmin())
    <a href="/teams" class="nav-link" @if(request()->is('teams') || request()->is('teams/*')) aria-current="page" @endif>Команды</a>
    <a href="/users" class="nav-link" @if($isUsers) aria-current="page" @endif>Пользователи</a>
    <a href="/applications" class="nav-link" @if($isApplications) aria-current="page" @endif>
        Заявки волонтёров
        @if (($pendingApplicationsCount ?? 0) > 0)
            <span class="nav-badge" aria-label="Заявок на рассмотрении: {{ $pendingApplicationsCount }}">{{ $pendingApplicationsCount }}</span>
        @endif
    </a>
    <a href="/reports" class="nav-link" @if($isReports) aria-current="page" @endif>Отчёты</a>
    <a href="/audit" class="nav-link" @if($isAudit) aria-current="page" @endif>Журнал</a>
    <a href="/notifications" class="nav-link" @if($isNotifications) aria-current="page" @endif>
        Уведомления
        @if (($unreadNotificationsCount ?? 0) > 0)
            <span class="nav-badge" aria-label="Непрочитанных уведомлений: {{ $unreadNotificationsCount }}">{{ $unreadNotificationsCount }}</span>
        @endif
    </a>
    <a href="/profile" class="nav-link" @if($isProfile) aria-current="page" @endif>Профиль</a>
    <form method="POST" action="/logout" class="nav-logout-form">
        @csrf
        <button type="submit" class="nav-logout-btn">Выход</button>
    </form>
@else
    <a href="/teams" class="nav-link" @if($isTeamsAny || $isTeamsList) aria-current="page" @endif>Команды</a>
    @if (isset($navTeam) && $navTeam !== null)
        <a href="/teams/{{ $navTeam->id }}" class="nav-link" @if($isMyTeam) aria-current="page" @endif>Моя команда</a>
    @endif
    <a href="/notifications" class="nav-link" @if($isNotifications) aria-current="page" @endif>
        Уведомления
        @if (($unreadNotificationsCount ?? 0) > 0)
            <span class="nav-badge" aria-label="Непрочитанных уведомлений: {{ $unreadNotificationsCount }}">{{ $unreadNotificationsCount }}</span>
        @endif
    </a>
    <a href="/profile" class="nav-link" @if($isProfile) aria-current="page" @endif>Профиль</a>
    <form method="POST" action="/logout" class="nav-logout-form">
        @csrf
        <button type="submit" class="nav-logout-btn">Выход</button>
    </form>
@endif
