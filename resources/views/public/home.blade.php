@extends('layouts.app')

@section('title', 'EcoCity — Сделаем наш город чище вместе')
@section('meta_description', 'EcoCity объединяет неравнодушных жителей для уборки парков, скверов, улиц и берегов водоёмов.')
@section('full_bleed', '1')

@push('meta')
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="EcoCity — Сделаем наш город чище вместе">
    <meta property="og:description" content="EcoCity объединяет неравнодушных жителей для уборки парков, скверов, улиц и берегов водоёмов.">
    <meta property="og:image" content="{{ asset('assets/images/hero.jpg') }}">
    <meta property="og:url" content="{{ url('/') }}">
@endpush

@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div>
            <h1>Сделаем наш город чище вместе</h1>
            <p>
                EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным.
                Присоединяйтесь к субботникам в парках, скверах и на берегах водоёмов — каждый час вашего времени делает городскую среду лучше.
            </p>
            <div class="btn-group mt-2">
                @guest
                    <a class="btn btn-accent" href="{{ route('volunteer.create') }}">Стать волонтёром</a>
                    <a class="btn btn-secondary" href="{{ route('events.index') }}">Смотреть мероприятия</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <a class="btn btn-accent" href="{{ route('events.index') }}">Управление мероприятиями</a>
                    @elseif ($userTeam === null)
                        <a class="btn btn-accent" href="{{ route('teams.index') }}">Найти команду</a>
                        <a class="btn btn-secondary" href="{{ route('events.index') }}">Мероприятия</a>
                    @elseif ($nearestTeamEvent !== null)
                        <a class="btn btn-accent" href="{{ route('events.show', $nearestTeamEvent) }}">Ближайшее мероприятие команды</a>
                        <a class="btn btn-secondary" href="{{ route('teams.show', $userTeam) }}">Моя команда</a>
                    @else
                        <a class="btn btn-accent" href="{{ route('events.index') }}">Выбрать мероприятие</a>
                        <a class="btn btn-secondary" href="{{ route('teams.show', $userTeam) }}">Моя команда</a>
                    @endif
                @endguest
            </div>
        </div>
        <div>
            <img class="hero-img" src="{{ asset('assets/images/hero.jpg') }}" alt="Волонтёры EcoCity на уборке парка">
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Наша миссия и цели</h2>
        <p>
            Мы формируем сообщество людей, которым небезразличен облик родного города. Наша миссия — сделать заботу об окружающей среде
            привычной частью жизни каждого жителя и превратить участие в эко-инициативах в удобный и понятный процесс.
        </p>
        <div class="card-grid card-grid-2 mt-2">
            <div class="card">
                <h3>Регулярная уборка территорий</h3>
                <p>Очищаем парки, скверы, улицы и берега водоёмов от бытового мусора, пластика и сухих веток.</p>
            </div>
            <div class="card">
                <h3>Вовлечение жителей</h3>
                <p>Помогаем добровольцам всех возрастов объединяться в команды и участвовать в городских акциях.</p>
            </div>
            <div class="card">
                <h3>Озеленение города</h3>
                <p>Увеличиваем площадь зелёных насаждений: высаживаем деревья, кустарники и цветы.</p>
            </div>
            <div class="card">
                <h3>Культура раздельного сбора</h3>
                <p>Развиваем привычку сортировать собранные отходы и отправлять их на переработку.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-mint">
    <div class="container">
        <h2>Почему стоит присоединиться</h2>
        <div class="card-grid card-grid-3 mt-2">
            <div class="card">
                <h3>Реальный результат</h3>
                <p>Уже после первого субботника вы видите, как преображается любимое место в городе.</p>
            </div>
            <div class="card">
                <h3>Команда единомышленников</h3>
                <p>Работайте вместе с друзьями, коллегами или знакомьтесь с активными жителями вашего района.</p>
            </div>
            <div class="card">
                <h3>Удобный график</h3>
                <p>Выбирайте мероприятия в будние или выходные дни, утром или вечером.</p>
            </div>
            <div class="card">
                <h3>Всё необходимое на месте</h3>
                <p>Перчатки, мешки, инвентарь и инструктаж по безопасности предоставляются организаторами.</p>
            </div>
            <div class="card">
                <h3>Учёт участия</h3>
                <p>История ваших мероприятий и отметки присутствия сохраняются в личном профиле.</p>
            </div>
            <div class="card">
                <h3>Забота о будущем</h3>
                <p>Вы делаете город чище и комфортнее для себя, близких и будущих поколений.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div>
                <h2>Предстоящие мероприятия</h2>
                <p class="muted">Выберите подходящую акцию и примите участие в составе команды.</p>
            </div>
            <a class="btn btn-secondary" href="{{ route('events.index') }}">Все мероприятия</a>
        </div>

        @if ($upcomingEvents->isEmpty())
            <div class="panel mt-2">
                <p class="muted" style="margin:0;">Предстоящих мероприятий пока нет. Загляните позже или следите за обновлениями.</p>
            </div>
        @else
            <div class="card-grid card-grid-3 mt-2">
                @foreach ($upcomingEvents as $event)
                    <article class="card">
                        <img class="card-img" src="{{ $event->thumbUrl() }}" alt="{{ $event->title }}">
                        <div>
                            <span class="badge">{{ $event->area?->name }}</span>
                            <span class="badge badge-info">{{ $event->status->label() }}</span>
                        </div>
                        <h3>{{ $event->title }}</h3>
                        <p>{{ $event->shortDescription(140) }}</p>
                        <div class="muted" style="font-size:0.9rem;">
                            <div>Дата: {{ \App\Support\DateTimeHelper::format($event->starts_at) }}</div>
                            <div>Место: {{ $event->location }}</div>
                            <div>Места: занято {{ $event->occupiedSeats() }}, свободно {{ $event->availableSeats() }}</div>
                        </div>
                        <div class="mt-1">
                            <a class="btn btn-primary btn-sm" href="{{ route('events.show', $event) }}">Подробнее</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

<x-stats-block :stats="$stats" />

@guest
<section class="section">
    <div class="container">
        <div class="panel" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
            <div>
                <h2>Готовы изменить город к лучшему?</h2>
                <p style="margin:0;">Подайте предварительную заявку волонтёра или сразу зарегистрируйтесь на платформе.</p>
            </div>
            <div class="btn-group">
                <a class="btn btn-primary" href="{{ route('volunteer.create') }}">Стать волонтёром</a>
                <a class="btn btn-secondary" href="{{ route('register') }}">Регистрация</a>
            </div>
        </div>
    </div>
</section>
@endguest
@endsection
