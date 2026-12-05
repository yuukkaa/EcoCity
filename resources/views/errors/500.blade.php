@extends('layouts.app')

@section('title', 'Ошибка сервера (500) — EcoCity')

@section('content')
<section class="panel" aria-labelledby="error-title">
    <h1 id="error-title">500 — Внутренняя ошибка сервера</h1>
    <p>Произошла непредвиденная ошибка при обработке запроса. Попробуйте обновить страницу позже.</p>
    <p class="mt-2">
        <a class="btn btn-primary" href="{{ route('home') }}">На главную страницу</a>
    </p>
</section>
@endsection
