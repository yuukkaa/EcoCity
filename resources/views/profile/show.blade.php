@extends('layouts.app')

@section('title', 'Профиль — EcoCity')
@section('meta_description', 'Личный профиль пользователя EcoCity.')

@section('content')
<h1>Мой профиль</h1>

<div class="card-grid card-grid-2">
    <section class="panel">
        <h2>Личные данные</h2>
        <dl class="form-stack">
            <div>
                <dt class="muted">Имя</dt>
                <dd style="margin:0; font-weight:700;">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="muted">Телефон</dt>
                <dd style="margin:0;">{{ $user->formattedPhone() }}</dd>
            </div>
            <div>
                <dt class="muted">Электронная почта</dt>
                <dd style="margin:0;">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="muted">Дата регистрации</dt>
                <dd style="margin:0;">{{ \App\Support\DateTimeHelper::format($user->created_at) }}</dd>
            </div>
            @if (! $user->isAdmin())
                <div>
                    <dt class="muted">Команда</dt>
                    <dd style="margin:0;">
                        @if ($membership && $membership->team)
                            <a href="{{ route('teams.show', $membership->team) }}">{{ $membership->team->name }}</a>
                            @if ($membership->is_captain)
                                <span class="badge">Капитан</span>
                            @endif
                        @else
                            Не состоит в команде (<a href="{{ route('teams.index') }}">найти команду</a>)
                        @endif
                    </dd>
                </div>
            @endif
            @if (! empty($user->volunteer_preferences))
                <div>
                    <dt class="muted">Предпочтения из заявки волонтёра</dt>
                    <dd style="margin:0;">
                        @if ($preferredArea)
                            <div>Направление: {{ $preferredArea->name }}</div>
                        @endif
                        @if (! empty($user->volunteer_preferences['preferred_times']))
                            <div>Время: {{ implode(', ', $user->volunteer_preferences['preferred_times']) }}</div>
                        @endif
                    </dd>
                </div>
            @endif
        </dl>
        <p class="mt-2">
            <a class="btn btn-secondary" href="{{ route('profile.password') }}">Сменить пароль</a>
        </p>
    </section>

    <section class="panel">
        <h2>Редактировать данные</h2>
        <form class="form-stack" method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="name">Имя *</label>
                <input
                    class="form-control @error('name') is-invalid @enderror"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $user->name) }}"
                    required
                    minlength="2"
                    maxlength="100"
                    @error('name') aria-describedby="name-error" aria-invalid="true" @enderror
                >
                @error('name')
                    <div class="field-error" id="name-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Номер телефона *</label>
                <input
                    class="form-control @error('phone') is-invalid @enderror"
                    id="phone"
                    name="phone"
                    type="tel"
                    value="{{ old('phone', $user->formattedPhone()) }}"
                    required
                    @error('phone') aria-describedby="phone-error" aria-invalid="true" @enderror
                >
                @error('phone')
                    <div class="field-error" id="phone-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Электронная почта *</label>
                <input
                    class="form-control @error('email') is-invalid @enderror"
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    @error('email') aria-describedby="email-error" aria-invalid="true" @enderror
                >
                @error('email')
                    <div class="field-error" id="email-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <button class="btn btn-primary" type="submit">Сохранить изменения</button>
            </div>
        </form>
    </section>
</div>

<section class="panel mt-2">
    <h2>Мои мероприятия</h2>

    <h3>Предстоящие мероприятия</h3>
    @if ($upcomingParticipations->isEmpty())
        <p class="muted">Нет предстоящих мероприятий, в состав регистрации которых вы включены.</p>
    @else
        <div class="table-scroll mb-2">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Направление</th>
                        <th>Дата и время</th>
                        <th>Команда</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($upcomingParticipations as $p)
                        <tr>
                            <td><a href="{{ route('events.show', $p->registration->event) }}">{{ $p->registration->event->title }}</a></td>
                            <td>{{ $p->registration->event->area?->name }}</td>
                            <td>{{ \App\Support\DateTimeHelper::format($p->registration->event->starts_at) }}</td>
                            <td>{{ $p->registration->team?->name }}</td>
                            <td><span class="badge">{{ $p->registration->event->status->label() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3>История участия</h3>
    @if ($completedParticipations->isEmpty())
        <p class="muted">Завершённых мероприятий с вашим участием пока нет.</p>
    @else
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Дата</th>
                        <th>Команда</th>
                        <th>Присутствие</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($completedParticipations as $p)
                        <tr>
                            <td><a href="{{ route('events.show', $p->registration->event) }}">{{ $p->registration->event->title }}</a></td>
                            <td>{{ \App\Support\DateTimeHelper::format($p->registration->event->starts_at) }}</td>
                            <td>{{ $p->registration->team?->name }}</td>
                            <td>
                                @if ($p->attended)
                                    <span class="badge">Присутствовал</span>
                                @else
                                    <span class="badge badge-danger">Отсутствовал</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
