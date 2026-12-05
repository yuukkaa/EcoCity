@extends('layouts.app')

@section('title', 'О компании — EcoCity')
@section('meta_description', 'Узнайте о миссии, принципах и направлениях деятельности волонтёрской платформы EcoCity.')
@section('full_bleed', '1')

@push('meta')
    <link rel="canonical" href="{{ url('/about') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="О компании — EcoCity">
    <meta property="og:description" content="Узнайте о миссии, принципах и направлениях деятельности волонтёрской платформы EcoCity.">
    <meta property="og:image" content="{{ asset('assets/images/about-team.jpg') }}">
    <meta property="og:url" content="{{ url('/about') }}">
@endpush

@section('content')
<section class="section">
    <div class="container hero-grid">
        <div>
            <h1>О компании EcoCity</h1>
            <p>
                EcoCity — это организация и платформа волонтёрских экологических мероприятий по уборке городских территорий,
                парков, скверов и берегов водоёмов. Мы объединяем добровольцев, команды и городские инициативы.
            </p>
            <p>
                Наши принципы: открытость, безопасность на каждой акции, ответственное обращение с отходами,
                командная работа и бережное отношение к природе.
            </p>
        </div>
        <div>
            <img class="hero-img" src="{{ asset('assets/images/about-team.jpg') }}" alt="Команда волонтёров EcoCity">
        </div>
    </div>
</section>

<section class="section section-mint">
    <div class="container">
        <h2>Направления экологической деятельности</h2>
        <div class="card-grid card-grid-2 mt-2">
            @foreach ($areas as $area)
                <article class="card">
                    <img class="card-img" src="{{ asset($area->placeholder_image) }}" alt="{{ $area->name }}">
                    <h3>{{ $area->name }}</h3>
                    <p>{{ $area->description }}</p>
                    <div class="muted">Опубликованных мероприятий: <strong>{{ $area->events_count }}</strong></div>
                    <div>
                        <a class="btn btn-primary btn-sm" href="{{ route('events.index', ['area_id' => $area->id]) }}">
                            Мероприятия направления
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Значимость волонтёрского движения</h2>
        <p>
            Волонтёры — сердце EcoCity. Городские службы не всегда успевают поддерживать порядок во всех уголках города,
            а участие жителей позволяет быстро решать проблемы загрязнения. Кроме того, человек, который однажды убирал
            мусор в парке, сам больше никогда не оставит его на газоне — так волонтёрство меняет отношение к городу.
        </p>
    </div>
</section>

<x-stats-block :stats="$stats" />
@endsection
