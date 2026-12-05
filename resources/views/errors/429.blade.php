@extends('layouts.app')

@section('title', 'Слишком много запросов (429) — EcoCity')

@section('content')
<section class="panel" aria-labelledby="error-title">
    <h1 id="error-title">429 — Слишком много запросов</h1>
    <p>Вы отправили слишком много запросов за короткое время. Пожалуйста, подождите немного и повторите попытку.</p>
    <p class="mt-2">
        <a class="btn btn-primary" href="{{ route('home') }}">На главную страницу</a>
    </p>
</section>
@endsection
