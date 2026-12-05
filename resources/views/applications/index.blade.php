@extends('layouts.app')

@section('title', 'Заявки волонтёров — EcoCity')

@section('content')
<h1>Заявки волонтёров</h1>

<form class="filter-bar" method="GET" action="{{ route('applications.index') }}">
    <div class="form-group">
        <label class="form-label" for="status">Статус</label>
        <select class="form-control" id="status" name="status">
            <option value="all" @selected($currentStatus === 'all')>Все статусы</option>
            <option value="pending" @selected($currentStatus === 'pending')>На рассмотрении</option>
            <option value="approved" @selected($currentStatus === 'approved')>Одобрена</option>
            <option value="rejected" @selected($currentStatus === 'rejected')>Отклонена</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="q">Поиск по имени или email</label>
        <input class="form-control" id="q" name="q" type="text" value="{{ $search }}" placeholder="Имя или email">
    </div>

    <div class="btn-group">
        <button class="btn btn-primary" type="submit">Применить</button>
        <a class="btn btn-secondary" href="{{ route('applications.index') }}">Сбросить</a>
    </div>
</form>

@if ($applications->isEmpty())
    <div class="panel">
        <p class="muted" style="margin:0;">Заявок по заданным параметрам не найдено.</p>
    </div>
@else
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>№</th>
                    <th>Заявитель</th>
                    <th>Контакты</th>
                    <th>Формат и направление</th>
                    <th>Время и комментарий</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($applications as $app)
                    <tr>
                        <td>{{ $app->id }}</td>
                        <td>
                            <strong>{{ $app->full_name }}</strong>
                            <div class="muted" style="font-size:0.85rem;">{{ \App\Support\DateTimeHelper::format($app->created_at) }}</div>
                        </td>
                        <td>
                            <div>{{ $app->email }}</div>
                            <div>{{ $app->formattedPhone() }}</div>
                        </td>
                        <td>
                            <div>{{ $app->participation_format->label() }}</div>
                            @if ($app->team_name)
                                <div class="muted">Команда: {{ $app->team_name }}</div>
                            @endif
                            <div class="muted">{{ $app->preferredArea?->name }}</div>
                        </td>
                        <td>
                            <div>{{ implode(', ', $app->preferred_times ?? []) }}</div>
                            @if ($app->comment)
                                <div class="pre-wrap muted" style="font-size:0.85rem;">{{ $app->comment }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge">{{ $app->status->label() }}</span>
                            @if ($app->rejection_reason)
                                <div class="muted mt-1" style="font-size:0.85rem;">Причина: {{ $app->rejection_reason }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($app->status === \App\Enums\VolunteerApplicationStatus::Pending)
                                <div class="form-stack" style="min-width:220px;">
                                    <form method="POST" action="{{ route('applications.approve', $app) }}">
                                        @csrf
                                        <button class="btn btn-primary btn-sm" type="submit">Одобрить</button>
                                    </form>
                                    <form class="form-stack" method="POST" action="{{ route('applications.reject', $app) }}">
                                        @csrf
                                        <label class="form-hint" for="reason-{{ $app->id }}">Причина отклонения (от 10 симв.)</label>
                                        <input
                                            class="form-control"
                                            id="reason-{{ $app->id }}"
                                            name="rejection_reason"
                                            type="text"
                                            minlength="10"
                                            maxlength="1000"
                                            required
                                            placeholder="Укажите причину"
                                        >
                                        <button class="btn btn-danger btn-sm" type="submit">Отклонить</button>
                                    </form>
                                </div>
                            @else
                                <span class="muted">Рассмотрена {{ \App\Support\DateTimeHelper::format($app->reviewed_at) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $applications->links() }}
@endif
@endsection
