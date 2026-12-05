@extends('layouts.app')

@section('title', 'Отчёт: '.$event->title.' — EcoCity')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
    <div>
        <h1 style="margin-bottom:0.25rem;">Отчёт по мероприятию «{{ $event->title }}»</h1>
        <div class="muted">{{ $event->area?->name }} · {{ \App\Support\DateTimeHelper::format($event->starts_at) }} · {{ $event->status->label() }}</div>
    </div>
    <div class="btn-group">
        <a class="btn btn-primary" href="{{ route('reports.event.csv', $event) }}">Экспорт в CSV</a>
        <a class="btn btn-secondary" href="{{ route('reports.index') }}">Все отчёты</a>
    </div>
</div>

<div class="stats-grid mb-3">
    <div class="stat-card">
        <div class="stat-value">{{ $event->confirmedRegistrations->count() }}</div>
        <div class="stat-label">подтверждённых команд</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $totalParticipants }}</div>
        <div class="stat-label">участников в снимке (из {{ $event->max_participants }})</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $attendedParticipants }}</div>
        <div class="stat-label">присутствовали</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $totalParticipants > 0 ? round(($attendedParticipants / $totalParticipants) * 100, 1) : 0 }}%</div>
        <div class="stat-label">явка</div>
    </div>
</div>

<section class="panel">
    <h2>Участники из снимка регистраций</h2>
    @if ($totalParticipants === 0)
        <p class="muted" style="margin:0;">Подтверждённых участников нет.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Команда</th>
                        <th>Участник</th>
                        <th>Email</th>
                        <th>Телефон</th>
                        <th>Присутствие</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($event->confirmedRegistrations as $reg)
                        @foreach ($reg->participants as $part)
                            <tr>
                                <td>{{ $reg->team?->name }}</td>
                                <td>{{ $part->user?->name }}</td>
                                <td>{{ $part->user?->email }}</td>
                                <td>{{ $part->user?->formattedPhone() }}</td>
                                <td>
                                    @if ($part->attended)
                                        <span class="badge">Присутствовал</span>
                                    @else
                                        <span class="badge badge-danger">Отсутствовал</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
