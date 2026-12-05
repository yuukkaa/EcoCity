<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"></head>
<body>
    <p>Здравствуйте, {{ $application->full_name }}!</p>
    <p>К сожалению, ваша предварительная заявка волонтёра №{{ $application->id }} была отклонена.</p>
    <p><strong>Причина:</strong> {{ $application->rejection_reason }}</p>
    <p>Вы можете обратиться к координатору EcoCity или подать заявку повторно после устранения замечаний.</p>
</body>
</html>
