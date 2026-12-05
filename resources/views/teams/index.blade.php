@extends('layouts.app')

@section('title', 'Команды — EcoCity')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
    <h1 style="margin:0;">Команды волонтёров</h1>
    @if ($canCreateTeam)
        <a class="btn btn-primary" href="{{ route('teams.create') }}">Создать команду</a>
    @endif
</div>

<form class="filter-bar" method="GET" action="{{ route('teams.index') }}">
    <div class="form-group">
        <label class="form-label" for="q">Поиск по названию</label>
        <input class="form-control" id="q" name="q" type="text" value="{{ $search }}" placeholder="Название команды">
    </div>

    <div class="form-group">
        <label class="form-label" for="sort">Сортировка</label>
        <select class="form-control" id="sort" name="sort">
            <option value="name" @selected($sort === 'name')>По названию</option>
            <option value="members" @selected($sort === 'members')>По количеству участников</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="dir">Направление</label>
        <select class="form-control" id="dir" name="dir">
            <option value="asc" @selected($dir === 'asc')>По возрастанию</option>
            <option value="desc" @selected($dir === 'desc')>По убыванию</option>
        </select>
    </div>

    <div class="form-group">
        <label class="choice-label">
            <input type="checkbox" name="has_spots" value="1" @checked($hasSpots)>
            <span>Есть свободные места</span>
        </label>
    </div>

    @if (auth()->user()->isAdmin())
        <div class="form-group">
            <label class="choice-label">
                <input type="checkbox" name="show_disbanded" value="1" @checked($showDisbanded)>
                <span>Показывать расформированные</span>
            </label>
        </div>
    @endif

    <div class="btn-group">
        <button class="btn btn-primary" type="submit">Применить</button>
        <a class="btn btn-secondary" href="{{ route('teams.index') }}">Сбросить</a>
    </div>
</form>

@if ($teams->isEmpty())
    <div class="panel">
        <p class="muted" style="margin:0;">Команды по заданным критериям не найдены.</p>
    </div>
@else
    <div class="card-grid card-grid-3">
        @foreach ($teams as $team)
            <article class="card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                    <h2 style="font-size:1.15rem; margin:0;">
                        <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                    </h2>
                    @if ($team->is_disbanded)
                        <span class="badge badge-danger">Расформирована</span>
                    @endif
                </div>
                <div class="muted">
                    Капитан: <strong>{{ $team->captainMembership?->user?->name ?? '—' }}</strong>
                </div>
                <div>
                    Участников: <strong>{{ $team->active_members_count }}</strong> из {{ $maxTeamSize }}
                </div>
                <div>
                    Подтверждённых мероприятий: <strong>{{ $team->confirmed_events_count }}</strong>
                </div>
                <div class="mt-1">
                    <a class="btn btn-secondary btn-sm" href="{{ route('teams.show', $team) }}">Открыть команду</a>
                </div>
            </article>
        @endforeach
    </div>

    {{ $teams->links() }}
@endif
@endsection
