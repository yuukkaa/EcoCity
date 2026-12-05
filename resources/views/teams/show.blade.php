@extends('layouts.app')

@section('title', $team->name.' — Команда — EcoCity')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
    <div>
        <h1 style="margin-bottom:0.25rem;">{{ $team->name }}</h1>
        @if ($team->is_disbanded)
            <span class="badge badge-danger">Команда расформирована ({{ \App\Support\DateTimeHelper::format($team->disbanded_at) }})</span>
        @else
            <span class="badge">Участников: {{ $team->activeMembers->count() }} / {{ $maxTeamSize }}</span>
        @endif
    </div>

    <div class="btn-group">
        @if ($isCaptain && ! $team->is_disbanded)
            <a class="btn btn-secondary" href="{{ route('teams.edit', $team) }}">Редактировать команду</a>
        @endif
        @if (! $isAdmin && ! $team->is_disbanded && ! $hasAnyTeam)
            @if ($userPendingRequest !== null)
                <form method="POST" action="{{ route('teams.requests.withdraw', $userPendingRequest) }}">
                    @csrf
                    <button class="btn btn-secondary" type="submit">Отозвать заявку</button>
                </form>
            @else
                <form method="POST" action="{{ route('teams.requests.store', $team) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Подать заявку в команду</button>
                </form>
            @endif
        @endif
        @if ($isMember && ! $team->is_disbanded)
            <form method="POST" action="{{ route('teams.leave', $team) }}">
                @csrf
                <button class="btn btn-danger" type="submit">
                    {{ $isCaptain && $team->activeMembers->count() === 1 ? 'Покинуть и расформировать команду' : 'Покинуть команду' }}
                </button>
            </form>
        @endif
    </div>
</div>

@if ($team->description)
    <section class="panel">
        <h2>О команде</h2>
        <p class="pre-wrap" style="margin:0;">{{ $team->description }}</p>
    </section>
@endif

<section class="panel">
    <h2>Состав команды</h2>
    @if ($team->activeMembers->isEmpty())
        <p class="muted" style="margin:0;">В команде нет активных участников.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Участник</th>
                        <th>Роль в команде</th>
                        <th>Дата вступления</th>
                        @if ($isCaptain)
                            <th>Действия</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($team->activeMembers as $member)
                        <tr>
                            <td>{{ $member->user?->name }}</td>
                            <td>
                                @if ($member->is_captain)
                                    <span class="badge">Капитан</span>
                                @else
                                    Участник
                                @endif
                            </td>
                            <td>{{ \App\Support\DateTimeHelper::format($member->joined_at) }}</td>
                            @if ($isCaptain)
                                <td>
                                    @if (! $member->is_captain)
                                        <form method="POST" action="{{ route('teams.kick', [$team, $member->user_id]) }}">
                                            @csrf
                                            <button class="btn btn-danger btn-sm" type="submit">Исключить</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if ($isCaptain && ! $team->is_disbanded)
    <section class="panel">
        <h2>Заявки на вступление</h2>
        @if ($pendingJoinRequests->isEmpty())
            <p class="muted" style="margin:0;">Новых заявок на рассмотрении нет.</p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Кандидат</th>
                            <th>Дата подачи</th>
                            <th>Решение</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingJoinRequests as $req)
                            <tr>
                                <td>
                                    <strong>{{ $req->user?->name }}</strong>
                                    <div class="muted">{{ $req->user?->email }}</div>
                                </td>
                                <td>{{ \App\Support\DateTimeHelper::format($req->created_at) }}</td>
                                <td>
                                    <div class="btn-group" style="align-items:flex-end;">
                                        <form method="POST" action="{{ route('teams.requests.approve', $req) }}">
                                            @csrf
                                            <button class="btn btn-primary btn-sm" type="submit">Одобрить</button>
                                        </form>
                                        <form class="btn-group" method="POST" action="{{ route('teams.requests.reject', $req) }}">
                                            @csrf
                                            <input class="form-control" style="width:180px;" name="comment" type="text" maxlength="500" placeholder="Комментарий (необязат.)">
                                            <button class="btn btn-danger btn-sm" type="submit">Отклонить</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($team->activeMembers->count() > 1)
        <section class="panel">
            <h2>Передача прав капитана</h2>
            <form class="form-grid form-grid-2" method="POST" action="{{ route('teams.transfer-captaincy', $team) }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="new_captain_id">Новый капитан *</label>
                    <select class="form-control @error('new_captain_id') is-invalid @enderror" id="new_captain_id" name="new_captain_id" required>
                        <option value="">Выберите участника</option>
                        @foreach ($team->activeMembers->where('is_captain', false) as $member)
                            <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                        @endforeach
                    </select>
                    @error('new_captain_id')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="current_password">Подтверждение текущим паролем *</label>
                    <input class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" type="password" required>
                    @error('current_password')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <button class="btn btn-primary" type="submit">Передать права капитана</button>
                </div>
            </form>
        </section>
    @endif

    @if (Route::has('teams.invites.store'))
        <section class="panel">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <h2 style="margin:0;">Ссылки-приглашения</h2>
                <form method="POST" action="{{ route('teams.invites.store', $team) }}">
                    @csrf
                    <button class="btn btn-primary btn-sm" type="submit">Создать приглашение</button>
                </form>
            </div>

            @if (session('created_invite_url'))
                <div class="alert alert-success mt-2">
                    <strong>Ссылка создана (показывается только один раз):</strong><br>
                    <code>{{ session('created_invite_url') }}</code>
                </div>
            @endif

            @if ($invites->isEmpty())
                <p class="muted mt-2" style="margin-bottom:0;">Приглашений пока нет.</p>
            @else
                <div class="table-scroll mt-2">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Создано</th>
                                <th>Действует до</th>
                                <th>Использований</th>
                                <th>Статус</th>
                                <th>Действие</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invites as $invite)
                                <tr>
                                    <td>{{ \App\Support\DateTimeHelper::format($invite->created_at) }}</td>
                                    <td>{{ \App\Support\DateTimeHelper::format($invite->expires_at) }}</td>
                                    <td>{{ $invite->uses_count }} / {{ $invite->max_uses }}</td>
                                    <td><span class="badge">{{ $invite->statusLabel() }}</span></td>
                                    <td>
                                        @if ($invite->isValid())
                                            <form method="POST" action="{{ route('teams.invites.revoke', [$team, $invite]) }}">
                                                @csrf
                                                <button class="btn btn-danger btn-sm" type="submit">Отозвать</button>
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
    @endif
@endif

<section class="panel">
    <h2>Регистрации команды на мероприятия</h2>
    @if ($registrations->isEmpty())
        <p class="muted" style="margin:0;">Регистраций на мероприятия нет.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Дата проведения</th>
                        <th>Участников</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registrations as $reg)
                        <tr>
                            <td><a href="{{ route('events.show', $reg->event) }}">{{ $reg->event?->title }}</a></td>
                            <td>{{ \App\Support\DateTimeHelper::format($reg->event?->starts_at) }}</td>
                            <td>{{ $reg->team_size }}</td>
                            <td>
                                <span class="badge">{{ $reg->status->label() }}</span>
                                @if ($reg->reason)
                                    <div class="muted" style="font-size:0.85rem;">{{ $reg->reason }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if ($isAdmin)
    <section class="panel">
        <h2>История членства (администратор)</h2>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Пользователь</th>
                        <th>Роль</th>
                        <th>Вступил</th>
                        <th>Вышел</th>
                        <th>Причина</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($membershipHistory as $hist)
                        <tr>
                            <td>{{ $hist->user?->name }} ({{ $hist->user?->email }})</td>
                            <td>{{ $hist->is_captain ? 'Капитан' : 'Участник' }}</td>
                            <td>{{ \App\Support\DateTimeHelper::format($hist->joined_at) }}</td>
                            <td>{{ $hist->left_at ? \App\Support\DateTimeHelper::format($hist->left_at) : 'Активен' }}</td>
                            <td>{{ $hist->leave_reason?->label() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
