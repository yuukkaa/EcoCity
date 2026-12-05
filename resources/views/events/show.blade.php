@extends('layouts.app')

@section('title', $event->title.' — EcoCity')
@section('meta_description', $event->metaDescription())

@push('meta')
    <link rel="canonical" href="{{ url('/events/'.$event->id) }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $event->title }}">
    <meta property="og:description" content="{{ $event->metaDescription() }}">
    <meta property="og:image" content="{{ $event->imageUrl() }}">
    <meta property="og:url" content="{{ url('/events/'.$event->id) }}">
@endpush

@section('content')
@php
    $occupied = $event->occupiedSeats();
    $available = $event->availableSeats();
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
    <div>
        <div style="display:flex; flex-wrap:wrap; gap:0.4rem; margin-bottom:0.5rem;">
            <span class="badge">{{ $event->area?->name }}</span>
            <span class="badge badge-info">{{ $event->status->label() }}</span>
        </div>
        <h1 style="margin:0;">{{ $event->title }}</h1>
    </div>

    @if ($isAdmin)
        <div class="btn-group">
            <a class="btn btn-secondary" href="{{ route('events.edit', $event) }}">Редактировать</a>
            @if (Route::has('reports.event'))
                <a class="btn btn-secondary" href="{{ route('reports.event', $event) }}">Отчёт по мероприятию</a>
            @endif
            @if ($event->status === \App\Enums\EventStatus::Draft)
                <form method="POST" action="{{ route('events.destroy', $event) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit">Удалить черновик</button>
                </form>
            @endif
        </div>
    @endif
</div>

@if ($event->status === \App\Enums\EventStatus::Cancelled && $event->cancellation_reason)
    <div class="alert alert-error">
        <strong>Мероприятие отменено.</strong> Причина: {{ $event->cancellation_reason }}
    </div>
@endif

<div class="card-grid card-grid-2 mb-3">
    <div class="panel" style="padding:0; overflow:hidden;">
        <img src="{{ $event->imageUrl() }}" alt="{{ $event->title }}" style="width:100%; height:100%; object-fit:cover;">
    </div>

    <section class="panel" style="margin-bottom:0;">
        <h2>Детали проведения</h2>
        <dl class="form-stack">
            <div>
                <dt class="muted">Дата и время проведения (Asia/Almaty)</dt>
                <dd style="margin:0; font-weight:700;">
                    {{ \App\Support\DateTimeHelper::format($event->starts_at) }} — {{ \App\Support\DateTimeHelper::format($event->ends_at) }}
                    ({{ $event->durationLabel() }})
                </dd>
            </div>
            <div>
                <dt class="muted">Адрес</dt>
                <dd style="margin:0;">{{ $event->location }}</dd>
            </div>
            <div>
                <dt class="muted">Период регистрации</dt>
                <dd style="margin:0;">
                    {{ \App\Support\DateTimeHelper::format($event->registration_starts_at) }} — {{ \App\Support\DateTimeHelper::format($event->registration_ends_at) }}
                </dd>
            </div>
            <div>
                <dt class="muted">Участники</dt>
                <dd style="margin:0;">
                    Занято: <strong>{{ $occupied }}</strong>, свободно: <strong>{{ $available }}</strong> (лимит: {{ $event->max_participants }})
                </dd>
            </div>
            <div>
                <dt class="muted">В листе ожидания</dt>
                <dd style="margin:0;">{{ $waitlistCount }} команд(ы)</dd>
            </div>
        </dl>
    </section>
</div>

<section class="panel">
    <h2>Описание</h2>
    <p class="pre-wrap" style="margin:0;">{{ $event->description }}</p>
</section>

<section class="panel">
    <h2>Участие команды</h2>
    @guest
        <p style="margin:0;">
            Участие в мероприятиях возможно только в составе команды.
            <a href="{{ route('login') }}">Войдите в систему</a>, чтобы зарегистрировать свою команду.
        </p>
    @elseif (! $isAdmin)
        @if ($userMembership === null)
            <p style="margin:0;">
                Вы не состоите в команде. <a href="{{ route('teams.index') }}">Найдите или создайте команду</a>, чтобы участвовать в мероприятиях.
            </p>
        @elseif ($userMembership->is_captain)
            @if ($teamRegistration !== null)
                <p>
                    Статус вашей команды «{{ $userMembership->team->name }}»:
                    <span class="badge">{{ $teamRegistration->status->label() }}</span>
                    @if ($teamRegistration->status === \App\Enums\RegistrationStatus::Waitlisted && $waitlistPosition !== null)
                        (позиция в очереди: <strong>{{ $waitlistPosition }}</strong>)
                    @endif
                </p>
                @if ($event->status === \App\Enums\EventStatus::RegistrationOpen && Route::has('events.registrations.cancel'))
                    <form method="POST" action="{{ route('events.registrations.cancel', $event) }}">
                        @csrf
                        <button class="btn btn-danger" type="submit">
                            {{ $teamRegistration->status === \App\Enums\RegistrationStatus::Waitlisted ? 'Выйти из листа ожидания' : 'Отменить регистрацию команды' }}
                        </button>
                    </form>
                @endif
            @elseif ($event->status === \App\Enums\EventStatus::RegistrationOpen)
                @if ($event->registration_starts_at->isFuture())
                    <p class="muted" style="margin:0;">
                        Регистрация начнётся {{ \App\Support\DateTimeHelper::format($event->registration_starts_at) }}
                    </p>
                @elseif ($event->registration_ends_at->isPast())
                    <p class="muted" style="margin:0;">Период регистрации завершился.</p>
                @elseif (Route::has('events.registrations.store'))
                    @if (session('offer_waitlist'))
                        <div class="alert alert-warning">
                            {{ session('offer_waitlist') }}
                        </div>
                        <form method="POST" action="{{ route('events.waitlist.store', $event) }}">
                            @csrf
                            <button class="btn btn-accent" type="submit">Встать в лист ожидания</button>
                        </form>
                    @else
                        <div class="btn-group">
                            <form method="POST" action="{{ route('events.registrations.store', $event) }}">
                                @csrf
                                <button class="btn btn-primary" type="submit">Зарегистрировать команду «{{ $userMembership->team->name }}»</button>
                            </form>
                            @if ($available < $userMembership->team->activeMembers()->count())
                                <form method="POST" action="{{ route('events.waitlist.store', $event) }}">
                                    @csrf
                                    <button class="btn btn-secondary" type="submit">Встать в лист ожидания</button>
                                </form>
                            @endif
                        </div>
                    @endif
                @endif
            @else
                <p class="muted" style="margin:0;">Регистрация на данное мероприятие недоступна.</p>
            @endif
        @else
            @if ($teamRegistration !== null)
                <p style="margin:0;">
                    Ваша команда «{{ $userMembership->team->name }}» имеет статус:
                    <span class="badge">{{ $teamRegistration->status->label() }}</span>.
                    @if ($teamRegistration->status === \App\Enums\RegistrationStatus::Confirmed)
                        {{ $userInSnapshot ? 'Вы включены в состав участников этой регистрации.' : 'Вы не включены в снимок участников этой регистрации.' }}
                    @endif
                </p>
            @else
                <p class="muted" style="margin:0;">Ваша команда «{{ $userMembership->team->name }}» не зарегистрирована на это мероприятие.</p>
            @endif
        @endif
    @else
        <p class="muted" style="margin:0;">Вы вошли как администратор (администраторы не участвуют в командах).</p>
    @endguest
</section>

<section class="panel">
    <h2>Зарегистрированные команды</h2>
    @if ($event->confirmedRegistrations->isEmpty())
        <p class="muted" style="margin:0;">Подтверждённых команд пока нет.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Команда</th>
                        <th>Участников</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($event->confirmedRegistrations as $reg)
                        <tr>
                            <td>{{ $reg->team?->name }}</td>
                            <td>{{ $reg->team_size }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if ($isAdmin)
    @if (Route::has('events.status') && count($event->status->allowedTransitions()) > 0)
        <section class="panel">
            <h2>Смена статуса мероприятия</h2>
            <form class="form-stack" method="POST" action="{{ route('events.status', $event) }}">
                @csrf
                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="status">Новый статус *</label>
                        <select class="form-control" id="status" name="status" required>
                            @foreach ($event->status->allowedTransitions() as $nextStatus)
                                <option value="{{ $nextStatus->value }}">{{ $nextStatus->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="comment">Комментарий</label>
                        <input class="form-control" id="comment" name="comment" type="text" maxlength="1000">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cancellation_reason">Причина отмены (обязательна при выборе статуса «Отменено», от 10 симв.)</label>
                    <input class="form-control" id="cancellation_reason" name="cancellation_reason" type="text" maxlength="1000">
                </div>
                <div>
                    <button class="btn btn-primary" type="submit">Изменить статус</button>
                </div>
            </form>
        </section>
    @endif

    <section class="panel">
        <h2>Все регистрации (администратор)</h2>
        @if ($allRegistrations->isEmpty())
            <p class="muted" style="margin:0;">Регистраций нет.</p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Команда</th>
                            <th>Статус</th>
                            <th>Размер</th>
                            <th>Состав участников</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allRegistrations as $reg)
                            <tr>
                                <td><strong>{{ $reg->team?->name }}</strong></td>
                                <td>
                                    <span class="badge">{{ $reg->status->label() }}</span>
                                    @if ($reg->reason)
                                        <div class="muted" style="font-size:0.85rem;">{{ $reg->reason }}</div>
                                    @endif
                                </td>
                                <td>{{ $reg->team_size }}</td>
                                <td>
                                    @if ($reg->participants->isNotEmpty())
                                        {{ $reg->participants->map(fn ($p) => $p->user?->name)->filter()->implode(', ') }}
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($reg->status->isActive() && Route::has('events.registrations.exclude'))
                                        <form class="form-stack" style="min-width:190px;" method="POST" action="{{ route('events.registrations.exclude', [$event, $reg]) }}">
                                            @csrf
                                            <input class="form-control" name="reason" type="text" minlength="3" maxlength="500" required placeholder="Причина исключения">
                                            <button class="btn btn-danger btn-sm" type="submit">Исключить</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($event->status === \App\Enums\EventStatus::Completed && Route::has('events.attendance'))
        <section class="panel">
            <h2>Отметка присутствия участников</h2>
            @if (! $canEditAttendance)
                <p class="muted">Срок редактирования отметок (7 дней после окончания мероприятия) истёк. Доступен только просмотр.</p>
            @endif
            <form method="POST" action="{{ route('events.attendance', $event) }}">
                @csrf
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Команда</th>
                                <th>Участник</th>
                                <th>Присутствовал</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allRegistrations->where('status', \App\Enums\RegistrationStatus::Confirmed) as $reg)
                                @foreach ($reg->participants as $part)
                                    <tr>
                                        <td>{{ $reg->team?->name }}</td>
                                        <td>{{ $part->user?->name }}</td>
                                        <td>
                                            <input
                                                type="checkbox"
                                                name="attended[]"
                                                value="{{ $part->id }}"
                                                @checked($part->attended)
                                                @disabled(! $canEditAttendance)
                                            >
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($canEditAttendance)
                    <div class="mt-2">
                        <button class="btn btn-primary" type="submit">Сохранить отметки присутствия</button>
                    </div>
                @endif
            </form>
        </section>
    @endif

    <section class="panel">
        <h2>История смены статусов</h2>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата и время</th>
                        <th>Исполнитель</th>
                        <th>Переход</th>
                        <th>Комментарий</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($statusHistories as $hist)
                        <tr>
                            <td>{{ \App\Support\DateTimeHelper::format($hist->created_at) }}</td>
                            <td>{{ $hist->is_system ? 'Система' : ($hist->user?->name ?? '—') }}</td>
                            <td>
                                {{ $hist->from_status ? $hist->from_status->label().' → ' : '' }}{{ $hist->to_status->label() }}
                            </td>
                            <td>{{ $hist->comment ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
