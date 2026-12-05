@extends('layouts.app')

@section('title', 'Редактировать команду — EcoCity')

@section('content')
<section class="panel" style="max-width: 600px; margin: 0 auto;">
    <h1>Редактировать команду «{{ $team->name }}»</h1>

    <form class="form-stack mt-2" method="POST" action="{{ route('teams.update', $team) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label class="form-label" for="name">Название команды *</label>
            <input
                class="form-control @error('name') is-invalid @enderror"
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $team->name) }}"
                required
                minlength="3"
                maxlength="50"
                @error('name') aria-describedby="name-error" aria-invalid="true" @enderror
            >
            @error('name')
                <div class="field-error" id="name-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Описание</label>
            <textarea
                class="form-control @error('description') is-invalid @enderror"
                id="description"
                name="description"
                rows="4"
                maxlength="2000"
                @error('description') aria-describedby="description-error" aria-invalid="true" @enderror
            >{{ old('description', $team->description) }}</textarea>
            @error('description')
                <div class="field-error" id="description-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="btn-group">
            <button class="btn btn-primary" type="submit">Сохранить</button>
            <a class="btn btn-secondary" href="{{ route('teams.show', $team) }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
