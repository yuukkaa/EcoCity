@extends('layouts.app')

@section('title', 'Журнал аудита — EcoCity')

@section('content')
<h1>Журнал аудита</h1>

<form class="filter-bar" method="GET" action="{{ route('audit.index') }}">
    <div class="form-group">
        <label class="form-label" for="user_id">Пользователь</label>
        <select class="form-control" id="user_id" name="user_id">
            <option value="">Все</option>
            <option value="system" @selected($filters['user_id'] === 'system')>Система / Гость</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected((string) $filters['user_id'] === (string) $u->id)>
                    {{ $u->name }} ({{ $u->email }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="entity_type">Тип объекта</label>
        <select class="form-control" id="entity_type" name="entity_type">
            <option value="">Все</option>
            @foreach ($entityTypes as $type)
                <option value="{{ $type }}" @selected($filters['entity_type'] === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="action">Действие</label>
        <select class="form-control" id="action" name="action">
            <option value="">Все</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected($filters['action'] === $act)>{{ $act }}</option>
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

    <div class="btn-group">
        <button class="btn btn-primary" type="submit">Применить</button>
        <a class="btn btn-secondary" href="{{ route('audit.index') }}">Сбросить</a>
    </div>
</form>

@if ($logs->isEmpty())
    <div class="panel">
        <p class="muted" style="margin:0;">Записей в журнале не найдено.</p>
    </div>
@else
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Дата и время</th>
                    <th>Пользователь</th>
                    <th>Действие</th>
                    <th>Объект</th>
                    <th>Было</th>
                    <th>Стало</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td>{{ \App\Support\DateTimeHelper::format($log->created_at) }}</td>
                        <td>{{ $log->actor_label }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->entity_type }}{{ $log->entity_id ? ' #'.$log->entity_id : '' }}</td>
                        <td>
                            @if ($log->old_values)
                                <code style="font-size:0.8rem;">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($log->new_values)
                                <code style="font-size:0.8rem;">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
@endif
@endsection
