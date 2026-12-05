@extends('layouts.app')

@section('title', 'Создать мероприятие — EcoCity')

@section('content')
<section class="panel" style="max-width: 780px; margin: 0 auto;">
    <h1>Создать мероприятие</h1>
    <p class="muted">Мероприятие создаётся в статусе «Черновик». Дата и время вводятся в часовом поясе Asia/Almaty.</p>

    <form class="form-stack mt-2" method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="form-group">
            <label class="form-label" for="title">Название *</label>
            <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" type="text" value="{{ old('title') }}" required minlength="5" maxlength="150">
            @error('title') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid form-grid-2">
            <div class="form-group">
                <label class="form-label" for="area_id">Направление деятельности *</label>
                <select class="form-control @error('area_id') is-invalid @enderror" id="area_id" name="area_id" required>
                    <option value="">Выберите направление</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected((string) old('area_id') === (string) $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
                @error('area_id') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_participants">Максимум участников *</label>
                <input class="form-control @error('max_participants') is-invalid @enderror" id="max_participants" name="max_participants" type="number" min="{{ $minTeamSize }}" max="1000" value="{{ old('max_participants', 20) }}" required>
                @error('max_participants') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="location">Адрес места проведения *</label>
            <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" type="text" value="{{ old('location') }}" required maxlength="255">
            @error('location') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid form-grid-2">
            <div class="form-group">
                <label class="form-label" for="starts_at">Дата и время начала *</label>
                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}" required>
                @error('starts_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="ends_at">Дата и время окончания *</label>
                <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}" required>
                @error('ends_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="registration_starts_at">Начало регистрации *</label>
                <input class="form-control @error('registration_starts_at') is-invalid @enderror" id="registration_starts_at" name="registration_starts_at" type="datetime-local" value="{{ old('registration_starts_at') }}" required>
                @error('registration_starts_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="registration_ends_at">Окончание регистрации *</label>
                <input class="form-control @error('registration_ends_at') is-invalid @enderror" id="registration_ends_at" name="registration_ends_at" type="datetime-local" value="{{ old('registration_ends_at') }}" required>
                @error('registration_ends_at') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Описание *</label>
            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="6" required minlength="50" maxlength="10000">{{ old('description') }}</textarea>
            @error('description') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="image">Изображение (JPEG, PNG или WebP, до 2 МБ, от 800×450 px)</label>
            <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            @error('image') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="btn-group">
            <button class="btn btn-primary" type="submit">Создать</button>
            <a class="btn btn-secondary" href="{{ route('events.index') }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
