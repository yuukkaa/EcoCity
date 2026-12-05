@extends('layouts.app')

@section('title', 'Редактировать мероприятие — EcoCity')

@section('content')
@php
    $lockScheduleAndLimit = in_array($event->status, [
        \App\Enums\EventStatus::RegistrationClosed,
        \App\Enums\EventStatus::Completed,
        \App\Enums\EventStatus::Cancelled,
    ], true);
@endphp

<section class="panel" style="max-width: 780px; margin: 0 auto;">
    <h1>Редактировать мероприятие</h1>
    <p class="muted">Статус: <strong>{{ $event->status->label() }}</strong> · Версия: {{ $event->version }}</p>

    <form class="form-stack mt-2" method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $event->version) }}">

        <div class="form-group">
            <label class="form-label" for="title">Название *</label>
            <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" type="text" value="{{ old('title', $event->title) }}" required minlength="5" maxlength="150">
            @error('title') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid form-grid-2">
            <div class="form-group">
                <label class="form-label" for="area_id">Направление деятельности *</label>
                <select class="form-control @error('area_id') is-invalid @enderror" id="area_id" name="area_id" required>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected((string) old('area_id', $event->area_id) === (string) $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
                @error('area_id') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_participants">Максимум участников *</label>
                <input class="form-control @error('max_participants') is-invalid @enderror" id="max_participants" name="max_participants" type="number" min="{{ $minTeamSize }}" max="1000" value="{{ old('max_participants', $event->max_participants) }}" required @disabled($lockScheduleAndLimit)>
                @error('max_participants') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="location">Адрес места проведения *</label>
            <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" type="text" value="{{ old('location', $event->location) }}" required maxlength="255">
            @error('location') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid form-grid-2">
            <div class="form-group">
                <label class="form-label" for="starts_at">Дата и время начала *</label>
                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', \App\Support\DateTimeHelper::toInput($event->starts_at)) }}" required @disabled($lockScheduleAndLimit)>
                @error('starts_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="ends_at">Дата и время окончания *</label>
                <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', \App\Support\DateTimeHelper::toInput($event->ends_at)) }}" required @disabled($lockScheduleAndLimit)>
                @error('ends_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="registration_starts_at">Начало регистрации *</label>
                <input class="form-control @error('registration_starts_at') is-invalid @enderror" id="registration_starts_at" name="registration_starts_at" type="datetime-local" value="{{ old('registration_starts_at', \App\Support\DateTimeHelper::toInput($event->registration_starts_at)) }}" required>
                @error('registration_starts_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="registration_ends_at">Окончание регистрации *</label>
                <input class="form-control @error('registration_ends_at') is-invalid @enderror" id="registration_ends_at" name="registration_ends_at" type="datetime-local" value="{{ old('registration_ends_at', \App\Support\DateTimeHelper::toInput($event->registration_ends_at)) }}" required>
                @error('registration_ends_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Описание *</label>
            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="6" required minlength="50" maxlength="10000">{{ old('description', $event->description) }}</textarea>
            @error('description') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="image">Новое изображение (JPEG, PNG или WebP, до 2 МБ, от 800×450 px)</label>
            <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            @error('image') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        @if ($event->image_path)
            <label class="choice-label">
                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                <span>Удалить изображение</span>
            </label>
        @endif

        <div class="btn-group">
            <button class="btn btn-primary" type="submit">Сохранить изменения</button>
            <a class="btn btn-secondary" href="{{ route('events.show', $event) }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
