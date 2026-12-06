<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мероприятие отменено</title>
</head>
<body>
    <h1>Здравствуйте, {{ $recipient->name }}!</h1>
    <p>Сообщаем вам, что экологическое мероприятие <strong>«{{ $event->title }}»</strong>, запланированное на {{ \App\Support\DateTimeHelper::format($event->starts_at) }}, было отменено.</p>
    <p><strong>Причина отмены:</strong></p>
    <p>{{ $reason }}</p>
    <p>Регистрация вашей команды была автоматически аннулирована. Вы можете выбрать другие мероприятия на платформе EcoCity.</p>
    <p><a href="{{ url('/events') }}">Перейти к списку мероприятий</a></p>
    <p>С уважением,<br>Команда EcoCity</p>
</body>
</html>
