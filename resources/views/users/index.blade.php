@extends('layouts.app')

@section('title', 'Пользователи — EcoCity')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
    <h1 style="margin:0;">Пользователи</h1>
    <a class="btn btn-secondary" href="{{ route('users.export', request()->query()) }}">Экспорт в CSV</a>
</div>

<form class="filter-bar" method="GET" action="{{ route('users.index') }}">
    <div class="form-group">
        <label class="form-label" for="q">Поиск (имя, email, телефон)</label>
        <input class="form-control" id="q" name="q" type="text" value="{{ $search }}" placeholder="Поиск...">
    </div>

    <div class="form-group">
        <label class="form-label" for="team">Команда</label>
        <select class="form-control" id="team" name="team">
            <option value="" @selected($teamFilter === '')>Все</option>
            <option value="in_team" @selected($teamFilter === 'in_team')>В команде</option>
            <option value="no_team" @selected($teamFilter === 'no_team')>Без команды</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="status">Статус</label>
        <select class="form-control" id="status" name="status">
            <option value="" @selected($statusFilter === '')>Все</option>
            <option value="active" @selected($statusFilter === 'active')>Активен</option>
            <option value="blocked" @selected($statusFilter === 'blocked')>Заблокирован</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="sort">Сортировка</label>
        <select class="form-control" id="sort" name="sort">
            <option value="created_at" @selected($sort === 'created_at')>По дате регистрации</option>
            <option value="name" @selected($sort === 'name')>По имени</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="dir">Направление</label>
        <select class="form-control" id="dir" name="dir">
            <option value="desc" @selected($dir === 'desc')>По убыванию</option>
            <option value="asc" @selected($dir === 'asc')>По возрастанию</option>
        </select>
    </div>

    <div class="btn-group">
        <button class="btn btn-primary" type="submit">Применить</button>
        <a class="btn btn-secondary" href="{{ route('users.index') }}">Сбросить</a>
    </div>
</form>

@if ($users->isEmpty())
    <div class="panel">
        <p class="muted" style="margin:0;">Пользователи не найдены.</p>
    </div>
@else
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Имя</th>
                    <th>Телефон</th>
                    <th>Email</th>
                    <th>Команда</th>
                    <th>Статус</th>
                    <th>Регистрация</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>
                            <strong>{{ $u->name }}</strong>
                            @if ($u->isAdmin())
                                <span class="badge badge-info">Администратор</span>
                            @endif
                        </td>
                        <td>{{ $u->formattedPhone() }}</td>
                        <td>{{ $u->email }}</td>
                        <td>
                            @if ($u->activeMembership && $u->activeMembership->team)
                                <a href="{{ route('teams.show', $u->activeMembership->team) }}">{{ $u->activeMembership->team->name }}</a>
                                @if ($u->activeMembership->is_captain)
                                    <span class="badge">Капитан</span>
                                @endif
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($u->is_blocked)
                                <span class="badge badge-danger">Заблокирован</span>
                                @if ($u->blocked_reason)
                                    <div class="muted" style="font-size:0.85rem;">{{ $u->blocked_reason }}</div>
                                @endif
                            @else
                                <span class="badge">Активен</span>
                            @endif
                        </td>
                        <td>{{ \App\Support\DateTimeHelper::format($u->created_at) }}</td>
                        <td>
                            @if (! $u->isAdmin())
                                @if ($u->is_blocked)
                                    <form method="POST" action="{{ route('users.unblock', $u) }}">
                                        @csrf
                                        <button class="btn btn-secondary btn-sm" type="submit">Разблокировать</button>
                                    </form>
                                @else
                                    <form class="form-stack" style="min-width:190px;" method="POST" action="{{ route('users.block', $u) }}">
                                        @csrf
                                        <input class="form-control" name="reason" type="text" minlength="3" maxlength="500" required placeholder="Причина блокировки">
                                        <button class="btn btn-danger btn-sm" type="submit">Заблокировать</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
@endif
@endsection
