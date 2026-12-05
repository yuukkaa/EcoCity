@extends('layouts.app')

@section('title', 'Приглашение в команду «'.$team->name.'» — EcoCity')

@section('content')
<section class="panel" style="max-width: 640px; margin: 0 auto;">
    <h1>Приглашение в команду «{{ $team->name }}»</h1>

    @if ($team->description)
        <p class="pre-wrap">{{ $team->description }}</p>
    @endif

    <dl class="form-stack mt-2">
        <div>
            <dt class="muted">Капитан команды</dt>
            <dd style="margin:0; font-weight:700;">{{ $team->captainMembership?->user?->name ?? '—' }}</dd>
        </div>
        <div>
            <dt class="muted">Участников в команде</dt>
            <dd style="margin:0;">{{ $team->activeMembers->count() }} из {{ config('ecocity.max_team_size', 10) }}</dd>
        </div>
    </dl>

    <div class="btn-group mt-3">
        @guest
            <a class="btn btn-primary" href="{{ route('login', ['intended' => '/invite/'.$token]) }}">Войти и вступить</a>
            <a class="btn btn-secondary" href="{{ route('register', ['intended' => '/invite/'.$token]) }}">Зарегистрироваться</a>
        @else
            <form method="POST" action="{{ route('invites.accept', $token) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Подтвердить вступление в команду</button>
            </form>
            <a class="btn btn-secondary" href="{{ route('teams.show', $team) }}">Страница команды</a>
        @endguest
    </div>
</section>
@endsection
