@php
    $user = auth()->user();
    $isGuest = $user === null;
    $isAdmin = $user !== null && $user->isAdmin();
@endphp

<ul class="nav-list">
    <li>
        <a class="nav-link" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Главная</a>
    </li>
    <li>
        <a class="nav-link" href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>О компании</a>
    </li>
    <li>
        <a class="nav-link" href="{{ route('events.index') }}" @if(request()->routeIs('events.*')) aria-current="page" @endif>Мероприятия</a>
    </li>

    @if ($isGuest)
        <li>
            <a class="nav-link" href="{{ route('volunteer.create') }}" @if(request()->routeIs('volunteer.*')) aria-current="page" @endif>Как стать волонтёром</a>
        </li>
        <li>
            <a class="nav-link" href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Вход</a>
        </li>
        <li>
            <a class="nav-link" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Регистрация</a>
        </li>
    @elseif ($isAdmin)
        <li>
            <a class="nav-link" href="{{ route('teams.index') }}" @if(request()->routeIs('teams.*')) aria-current="page" @endif>Команды</a>
        </li>
        <li>
            <a class="nav-link" href="{{ Route::has('users.index') ? route('users.index') : url('/users') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>Пользователи</a>
        </li>
        <li>
            <a class="nav-link" href="{{ Route::has('applications.index') ? route('applications.index') : url('/applications') }}" @if(request()->routeIs('applications.*')) aria-current="page" @endif>
                Заявки волонтёров
                @if (($headerPendingApplicationsCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="На рассмотрении: {{ $headerPendingApplicationsCount }}">{{ $headerPendingApplicationsCount }}</span>
                @endif
            </a>
        </li>
        <li>
            <a class="nav-link" href="{{ Route::has('reports.index') ? route('reports.index') : url('/reports') }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>Отчёты</a>
        </li>
        <li>
            <a class="nav-link" href="{{ Route::has('audit.index') ? route('audit.index') : url('/audit') }}" @if(request()->routeIs('audit.*')) aria-current="page" @endif>Журнал</a>
        </li>
        <li>
            <a class="nav-link" href="{{ Route::has('notifications.index') ? route('notifications.index') : url('/notifications') }}" @if(request()->routeIs('notifications.*')) aria-current="page" @endif>
                Уведомления
                @if (($headerUnreadNotificationsCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="Непрочитанных: {{ $headerUnreadNotificationsCount }}">{{ $headerUnreadNotificationsCount }}</span>
                @endif
            </a>
        </li>
        <li>
            <a class="nav-link" href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Профиль</a>
        </li>
        <li>
            <form class="nav-logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="nav-logout-btn" type="submit">Выход</button>
            </form>
        </li>
    @else
        <li>
            <a class="nav-link" href="{{ route('teams.index') }}" @if(request()->routeIs('teams.*') && !request()->is('teams/' . ($headerActiveTeamId ?? -1))) aria-current="page" @endif>Команды</a>
        </li>
        @if (! empty($headerActiveTeamId))
            <li>
                <a class="nav-link" href="{{ Route::has('teams.show') ? route('teams.show', $headerActiveTeamId) : url('/teams/' . $headerActiveTeamId) }}" @if(request()->is('teams/' . $headerActiveTeamId . '*')) aria-current="page" @endif>Моя команда</a>
            </li>
        @endif
        <li>
            <a class="nav-link" href="{{ Route::has('notifications.index') ? route('notifications.index') : url('/notifications') }}" @if(request()->routeIs('notifications.*')) aria-current="page" @endif>
                Уведомления
                @if (($headerUnreadNotificationsCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="Непрочитанных: {{ $headerUnreadNotificationsCount }}">{{ $headerUnreadNotificationsCount }}</span>
                @endif
            </a>
        </li>
        <li>
            <a class="nav-link" href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Профиль</a>
        </li>
        <li>
            <form class="nav-logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="nav-logout-btn" type="submit">Выход</button>
            </form>
        </li>
    @endif
</ul>
