@extends('layouts.app')

@section('title', 'Экологические мероприятия — EcoCity')
@section('meta_description', 'Список волонтёрских экологических мероприятий EcoCity: уборка парков, берегов водоёмов, улиц и озеленение.')

@push('meta')
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Экологические мероприятия — EcoCity">
    <meta property="og:description" content="Список волонтёрских экологических мероприятий EcoCity.">
    <meta property="og:image" content="{{ asset('assets/images/event-park.jpg') }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
@endpush

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:0.5rem;">
    <h1 style="margin:0;">Экологические мероприятия</h1>
    @if ($isAdmin)
        <a class="btn btn-primary" href="{{ route('events.create') }}">Создать мероприятие</a>
    @endif
</div>
<p class="muted mb-2">Выбирайте субботники и акции по озеленению города и участвуйте вместе со своей командой.</p>

<form class="filter-bar" method="GET" action="{{ route('events.index') }}">
    <div class="form-group">
        <label class="form-label" for="area_id">Направление</label>
        <select class="form-control" id="area_id" name="area_id">
            <option value="">Все направления</option>
            @foreach ($areas as $area)
                <option value="{{ $area->id }}" @selected((string) $filters['area_id'] === (string) $area->id)>
                    {{ $area->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="status">Статус</label>
        <select class="form-control" id="status" name="status">
            <option value="">Все статусы</option>
            @foreach ($statuses as $st)
                @if ($isAdmin || $st !== \App\Enums\EventStatus::Draft)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>
                        {{ $st->label() }}
                    </option>
                @endif
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="date_from">Дата с</label>
        <input class="form-control" id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] }}">
    </div>

    <div class="form-group">
        <label class="form-label" for="date_to">Дата по</label>
        <input class="form-control" id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] }}">
    </div>

    <div class="form-group">
        <label class="form-label" for="q">Поиск (название, адрес)</label>
        <input class="form-control" id="q" name="q" type="text" value="{{ $filters['q'] }}" placeholder="Поиск...">
    </div>

    <div class="form-group">
        <label class="form-label" for="sort">Сортировка</label>
        <select class="form-control" id="sort" name="sort">
            <option value="date" @selected($filters['sort'] === 'date')>По дате проведения</option>
            <option value="available_seats" @selected($filters['sort'] === 'available_seats')>По свободным местам</option>
        </select>
    </div>

    <div class="form-group">
        <label class="choice-label">
            <input type="checkbox" name="only_available" value="1" @checked($filters['only_available'])>
            <span>Только со свободными местами</span>
        </label>
    </div>

    <div class="btn-group">
        <button class="btn btn-primary" type="submit">Применить</button>
        <a class="btn btn-secondary" href="{{ route('events.index') }}">Сбросить</a>
    </div>
</form>

@if ($events->isEmpty())
    <div class="panel">
        <p class="muted" style="margin:0;">Мероприятия по выбранным параметрам не найдены.</p>
    </div>
@else
    <div class="card-grid card-grid-3">
        @foreach ($events as $event)
            @php
                $occupied = $event->occupiedSeats();
                $available = $event->availableSeats();
                $captainReg = $captainRegistrations->get($event->id);
            @endphp
            <article class="card">
                <img class="card-img" src="{{ $event->thumbUrl() }}" alt="{{ $event->title }}">
                <div style="display:flex; flex-wrap:wrap; gap:0.35rem;">
                    <span class="badge">{{ $event->area?->name }}</span>
                    <span class="badge badge-info">{{ $event->status->label() }}</span>
                    @if ($captainReg !== null)
                        <span class="badge badge-warning">Ваша команда: {{ $captainReg->status->label() }}</span>
                    @endif
                </div>
                <h2 style="font-size:1.15rem; margin:0;">
                    <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                </h2>
                <p>{{ $event->shortDescription(200) }}</p>
                <div class="muted" style="font-size:0.9rem;">
                    <div><strong>Дата:</strong> {{ \App\Support\DateTimeHelper::format($event->starts_at) }}</div>
                    <div><strong>Адрес:</strong> {{ $event->location }}</div>
                    <div><strong>Места:</strong> занято {{ $occupied }}, свободно {{ $available }} (лимит {{ $event->max_participants }})</div>
                </div>
                <div class="mt-1">
                    <a class="btn btn-primary btn-sm" href="{{ route('events.show', $event) }}">Подробнее</a>
                </div>
            </article>
        @endforeach
    </div>

    {{ $events->links() }}
@endif
@endsection
