@extends('layouts.app')

@section('title', 'Вход — EcoCity')
@section('meta_description', 'Вход в личный кабинет платформы EcoCity.')

@section('content')
<section class="panel" style="max-width: 480px; margin: 0 auto;">
    <h1>Вход</h1>

    <form class="form-stack mt-2" method="POST" action="{{ route('login') }}">
        @csrf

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
                autocomplete="current-password"
                @error('password') aria-describedby="password-error" aria-invalid="true" @enderror
            >
            @error('password')
                <div class="field-error" id="password-error">{{ $message }}</div>
            @enderror
        </div>

        <label class="choice-label">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Запомнить меня</span>
        </label>

        <div class="btn-group mt-1">
            <button class="btn btn-primary" type="submit">Войти</button>
            <a class="btn btn-secondary" href="{{ route('register') }}">Регистрация</a>
        </div>
    </form>
</section>
@endsection
