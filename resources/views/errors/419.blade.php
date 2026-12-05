@extends('layouts.app')

@section('title', 'Сессия истекла (419) — EcoCity')

@section('content')
<section class="panel" aria-labelledby="error-title">
    <h1 id="error-title">419 — Страница устарела</h1>
    <p>Срок действия формы или CSRF-токена истёк. Пожалуйста, обновите страницу и повторите попытку.</p>
    <p class="mt-2">
        <a class="btn btn-primary" href="{{ route('home') }}">На главную страницу</a>
    </p>
</section>
@endsection
