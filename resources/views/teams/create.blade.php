@extends('layouts.app')

@section('title', 'Создать команду — EcoCity')

@section('content')
<section class="panel" style="max-width: 600px; margin: 0 auto;">
    <h1>Создать команду</h1>
    <p class="muted">Вы автоматически станете капитаном созданной команды.</p>

    <form class="form-stack mt-2" method="POST" action="{{ route('teams.store') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="name">Название команды *</label>
            <input
                class="form-control @error('name') is-invalid @enderror"
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                minlength="3"
                maxlength="50"
                aria-describedby="name-hint @error('name') name-error @enderror"
                @error('name') aria-invalid="true" @enderror
            >
            <div class="form-hint" id="name-hint">От 3 до 50 символов, уникальное среди активных команд</div>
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
            >{{ old('description') }}</textarea>
            @error('description')
                <div class="field-error" id="description-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="btn-group">
            <button class="btn btn-primary" type="submit">Создать команду</button>
            <a class="btn btn-secondary" href="{{ route('teams.index') }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
