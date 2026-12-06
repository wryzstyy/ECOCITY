<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Решение по заявке волонтёра</title>
</head>
<body>
    <h1>Здравствуйте, {{ $application->full_name }}!</h1>
    <p>К сожалению, ваша предварительная заявка волонтёра №{{ $application->id }} была отклонена.</p>
    <p><strong>Причина отклонения:</strong></p>
    <p>{{ $reason }}</p>
    <p>Вы можете обратиться к организаторам EcoCity или подать заявку повторно после устранения указанной причины.</p>
    <p>С уважением,<br>Команда EcoCity</p>
</body>
</html>
