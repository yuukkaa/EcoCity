<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"></head>
<body>
    <p>Здравствуйте, {{ $recipientName }}!</p>
    <p>Сообщаем вам, что экологическое мероприятие «{{ $event->title }}» (запланированное на {{ \App\Support\DateTimeHelper::format($event->starts_at) }}) было отменено.</p>
    <p><strong>Причина отмены:</strong> {{ $event->cancellation_reason }}</p>
    <p>Регистрация вашей команды была автоматически аннулирована.</p>
</body>
</html>
