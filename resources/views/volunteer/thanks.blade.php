@extends('layouts.app')

@section('title', 'Заявка принята — EcoCity')

@section('content')
<section class="panel" style="max-width: 620px; margin: 0 auto;">
    <h1>Заявка принята</h1>
    @if ($applicationId)
        <p>Спасибо! Ваша предварительная заявка волонтёра <strong>№{{ $applicationId }}</strong> успешно отправлена.</p>
    @else
        <p>Спасибо! Ваша заявка принята на рассмотрение.</p>
    @endif
    <p class="muted">После рассмотрения заявки администратором на указанную вами электронную почту поступит письмо с дальнейшими инструкциями.</p>
    <div class="btn-group mt-2">
        <a class="btn btn-primary" href="{{ route('home') }}">На главную</a>
        <a class="btn btn-secondary" href="{{ route('events.index') }}">Смотреть мероприятия</a>
    </div>
</section>
@endsection
