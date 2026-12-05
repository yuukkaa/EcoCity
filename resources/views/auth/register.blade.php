@extends('layouts.app')

@section('title', 'Регистрация — EcoCity')
@section('meta_description', 'Создайте учётную запись на платформе волонтёрских экологических мероприятий EcoCity.')

@section('content')
<section class="panel" style="max-width: 560px; margin: 0 auto;">
    <h1>Регистрация</h1>
    <p class="muted">Создайте учётную запись, чтобы вступать в команды и участвовать в экологических мероприятиях.</p>

    <form class="form-stack mt-2" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="name">Имя *</label>
            <input
                class="form-control @error('name') is-invalid @enderror"
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                minlength="2"
                maxlength="100"
                autocomplete="name"
                @error('name') aria-describedby="name-error" aria-invalid="true" @enderror
            >
            @error('name')
                <div class="field-error" id="name-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="phone">Номер телефона *</label>
            <input
                class="form-control @error('phone') is-invalid @enderror"
                id="phone"
                name="phone"
                type="tel"
                value="{{ old('phone') }}"
                placeholder="+7 (701) 123-45-67"
                required
                autocomplete="tel"
                aria-describedby="phone-hint @error('phone') phone-error @enderror"
                @error('phone') aria-invalid="true" @enderror
            >
            <div class="form-hint" id="phone-hint">Например: +7 (701) 123-45-67 или 87011234567</div>
            @error('phone')
                <div class="field-error" id="phone-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Электронная почта *</label>
            <input
                class="form-control @error('email') is-invalid @enderror"
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                @error('email') aria-describedby="email-error" aria-invalid="true" @enderror
            >
            @error('email')
                <div class="field-error" id="email-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Пароль *</label>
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
            <label class="form-label" for="password_confirmation">Подтверждение пароля *</label>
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
            <button class="btn btn-primary" type="submit">Зарегистрироваться</button>
            <a class="btn btn-secondary" href="{{ route('login') }}">Уже есть аккаунт? Войти</a>
        </div>
    </form>
</section>
@endsection
