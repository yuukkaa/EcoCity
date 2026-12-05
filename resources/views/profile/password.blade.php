@extends('layouts.app')

@section('title', 'Смена пароля — EcoCity')
@section('meta_description', 'Смена пароля учётной записи EcoCity.')

@section('content')
<section class="panel" style="max-width: 500px; margin: 0 auto;">
    <h1>Смена пароля</h1>

    <form class="form-stack mt-2" method="POST" action="{{ route('profile.password.update') }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label class="form-label" for="current_password">Текущий пароль *</label>
            <input
                class="form-control @error('current_password') is-invalid @enderror"
                id="current_password"
                name="current_password"
                type="password"
                required
                autocomplete="current-password"
                @error('current_password') aria-describedby="current-password-error" aria-invalid="true" @enderror
            >
            @error('current_password')
                <div class="field-error" id="current-password-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Новый пароль *</label>
            <input
                class="form-control @error('password') is-invalid @enderror"
                id="password"
                name="password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                aria-describedby="password-hint @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror
            >
            <div class="form-hint" id="password-hint">Не менее 8 символов, минимум одна буква и одна цифра</div>
            @error('password')
                <div class="field-error" id="password-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Подтверждение нового пароля *</label>
            <input
                class="form-control"
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <div class="btn-group mt-1">
            <button class="btn btn-primary" type="submit">Сменить пароль</button>
            @if (! auth()->user()->must_change_password)
                <a class="btn btn-secondary" href="{{ route('profile.show') }}">Отмена</a>
            @endif
        </div>
    </form>
</section>
@endsection
