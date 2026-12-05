@extends('layouts.app')

@section('title', 'Доступ запрещён (403) — EcoCity')

@section('content')
<section class="panel" aria-labelledby="error-title">
    <h1 id="error-title">403 — Доступ запрещён</h1>
    <p>{{ $exception->getMessage() ?: 'У вас нет прав для выполнения этого действия или просмотра страницы.' }}</p>
    <p class="mt-2">
        <a class="btn btn-primary" href="{{ route('home') }}">На главную страницу</a>
    </p>
</section>
@endsection
