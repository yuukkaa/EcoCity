@extends('layouts.app')

@section('title', 'Страница не найдена (404) — EcoCity')

@section('content')
<section class="panel" aria-labelledby="error-title">
    <h1 id="error-title">404 — Страница не найдена</h1>
    <p>{{ $exception->getMessage() ?: 'Запрошенная страница или запись не найдена.' }}</p>
    <p class="mt-2">
        <a class="btn btn-primary" href="{{ route('home') }}">На главную страницу</a>
    </p>
</section>
@endsection
