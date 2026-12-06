<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заявка волонтёра одобрена</title>
</head>
<body>
    <h1>Добро пожаловать в EcoCity, {{ $user->name }}!</h1>
    <p>Ваша предварительная заявка волонтёра одобрена. Для вас создана учётная запись на платформе EcoCity.</p>
    <p><strong>Данные для входа:</strong></p>
    <ul>
        <li>Электронная почта: {{ $user->email }}</li>
        <li>Временный пароль: <strong>{{ $temporaryPassword }}</strong></li>
    </ul>
    <p>При первом входе система попросит вас задать новый постоянный пароль.</p>
    @if ($joinedTeamName)
        <p>Также от вашего имени автоматически отправлена заявка на вступление в команду «{{ $joinedTeamName }}».</p>
    @endif
    <p>Войти в систему: <a href="{{ url('/login') }}">{{ url('/login') }}</a></p>
    <p>С уважением,<br>Команда EcoCity</p>
</body>
</html>
