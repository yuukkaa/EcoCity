@extends('layouts.app')

@section('title', 'Отчёты — EcoCity')

@section('content')
<h1>Отчёты</h1>

<form class="filter-bar" method="GET" action="{{ route('reports.index') }}">
    <div class="form-group">
        <label class="form-label" for="date_from">Период с</label>
        <input class="form-control" id="date_from" name="date_from" type="date" value="{{ $dateFrom }}">
    </div>

    <div class="form-group">
        <label class="form-label" for="date_to">Период по</label>
        <input class="form-control" id="date_to" name="date_to" type="date" value="{{ $dateTo }}">
    </div>

    <div class="btn-group">
        <button class="btn btn-primary" type="submit">Сформировать</button>
        <a class="btn btn-secondary" href="{{ route('reports.index') }}">Сбросить</a>
    </div>
</form>

<section class="panel">
    <h2>Сводный отчёт по направлениям</h2>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Направление</th>
                    <th>Черновики</th>
                    <th>Откр. рег.</th>
                    <th>Закр. рег.</th>
                    <th>Заверш.</th>
                    <th>Отмен.</th>
                    <th>Уник. команд</th>
                    <th>Уник. участников</th>
                    <th>Средняя заполн.</th>
                    <th>Присутствие</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($areaSummary as $row)
                    <tr>
                        <td><strong>{{ $row->name }}</strong></td>
                        <td>{{ $row->draft_count }}</td>
                        <td>{{ $row->open_count }}</td>
                        <td>{{ $row->closed_count }}</td>
                        <td>{{ $row->completed_count }}</td>
                        <td>{{ $row->cancelled_count }}</td>
                        <td>{{ $row->unique_teams_count }}</td>
                        <td>{{ $row->unique_participants_count }}</td>
                        <td>{{ number_format($row->avg_fill_percent, 1, '.', '') }}%</td>
                        <td>{{ number_format($row->attendance_percent, 1, '.', '') }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Топ-10 волонтёров по посещённым мероприятиям</h2>
    @if ($topVolunteers->isEmpty())
        <p class="muted" style="margin:0;">Данных о посещении завершённых мероприятий за выбранный период нет.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Волонтёр</th>
                        <th>Email</th>
                        <th>Посещено мероприятий</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topVolunteers as $index => $vol)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong>{{ $vol->name }}</strong></td>
                            <td>{{ $vol->email }}</td>
                            <td>{{ $vol->visited_events_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="panel">
    <h2>Отчёты по мероприятиям</h2>
    @if ($events->isEmpty())
        <p class="muted" style="margin:0;">Мероприятий за выбранный период не найдено.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Направление</th>
                        <th>Дата проведения</th>
                        <th>Статус</th>
                        <th>Занято / Лимит</th>
                        <th>Отчёт</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $ev)
                        <tr>
                            <td><a href="{{ route('events.show', $ev) }}">{{ $ev->title }}</a></td>
                            <td>{{ $ev->area?->name }}</td>
                            <td>{{ \App\Support\DateTimeHelper::format($ev->starts_at) }}</td>
                            <td><span class="badge">{{ $ev->status->label() }}</span></td>
                            <td>{{ $ev->occupiedSeats() }} / {{ $ev->max_participants }}</td>
                            <td>
                                <div class="btn-group">
                                    <a class="btn btn-primary btn-sm" href="{{ route('reports.event', $ev) }}">Открыть</a>
                                    <a class="btn btn-secondary btn-sm" href="{{ route('reports.event.csv', $ev) }}">CSV</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $events->links() }}
    @endif
</section>
@endsection
