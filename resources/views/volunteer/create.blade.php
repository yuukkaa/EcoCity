@extends('layouts.app')

@section('title', 'Как стать волонтёром — EcoCity')
@section('meta_description', 'Пошаговая инструкция и форма предварительной заявки волонтёра EcoCity.')

@push('meta')
    <link rel="canonical" href="{{ url('/volunteer') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Как стать волонтёром — EcoCity">
    <meta property="og:description" content="Пошаговая инструкция и форма предварительной заявки волонтёра EcoCity.">
    <meta property="og:image" content="{{ asset('assets/images/volunteer.jpg') }}">
    <meta property="og:url" content="{{ url('/volunteer') }}">
@endpush

@section('content')
<h1>Как стать волонтёром</h1>

<div class="card-grid card-grid-2 mb-3">
    <section class="panel">
        <h2>Пять шагов до участия</h2>
        <ol class="form-stack" style="padding-left: 1.25rem;">
            <li>Ознакомиться с деятельностью EcoCity и направлениями работы.</li>
            <li>Подать предварительную заявку на вступление в сообщество волонтёров (или сразу <a href="{{ route('register') }}">зарегистрироваться на платформе</a>).</li>
            <li>Создать команду или присоединиться к существующей.</li>
            <li>Выбрать подходящее экологическое мероприятие.</li>
            <li>Принять участие в мероприятии в составе команды — инвентарь и инструктаж предоставляются на месте.</li>
        </ol>
    </section>

    <div class="panel" style="padding: 0; overflow: hidden;">
        <img src="{{ asset('assets/images/volunteer.jpg') }}" alt="Волонтёры на акции EcoCity" style="width:100%; height:100%; object-fit:cover;">
    </div>
</div>

@auth
    <section class="panel">
        <h2>Вы уже участник сообщества</h2>
        <p>Вы авторизованы на платформе и можете сразу перейти к выбору или созданию команды.</p>
        <a class="btn btn-primary" href="{{ route('teams.index') }}">Перейти к командам</a>
    </section>
@else
    <section class="panel">
        <h2>Предварительная заявка волонтёра</h2>
        <p class="muted">Поля, отмеченные звёздочкой (*), обязательны для заполнения.</p>

        @if ($errors->has('email') && str_contains($errors->first('email'), 'уже зарегистрирован'))
            <div class="alert alert-warning">
                {{ $errors->first('email') }}
                <a href="{{ route('login') }}">Перейти на страницу входа</a>.
            </div>
        @endif

        <form class="form-stack mt-2" method="POST" action="{{ route('volunteer.store') }}">
            @csrf

            <div class="honeypot-field" aria-hidden="true">
                <label for="website">Оставьте это поле пустым</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="full_name">Имя и фамилия *</label>
                    <input
                        class="form-control @error('full_name') is-invalid @enderror"
                        id="full_name"
                        name="full_name"
                        type="text"
                        value="{{ old('full_name') }}"
                        placeholder="Например: Айгерим Садыкова"
                        required
                        minlength="2"
                        maxlength="100"
                        aria-describedby="full_name-hint @error('full_name') full_name-error @enderror"
                        @error('full_name') aria-invalid="true" @enderror
                    >
                    <div class="form-hint" id="full_name-hint">Только буквы, пробел и дефис, минимум два слова</div>
                    @error('full_name')
                        <div class="field-error" id="full_name-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Электронная почта *</label>
                    <input
                        class="form-control @error('email') is-invalid @enderror"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="name@example.com"
                        required
                        @error('email') aria-describedby="email-error" aria-invalid="true" @enderror
                    >
                    @error('email')
                        <div class="field-error" id="email-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Номер телефона *</label>
                    <input
                        class="form-control @error('phone') is-invalid @enderror"
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        placeholder="+7 (701) 123-45-67"
                        required
                        @error('phone') aria-describedby="phone-error" aria-invalid="true" @enderror
                    >
                    @error('phone')
                        <div class="field-error" id="phone-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="preferred_area_id">Предпочтительное направление *</label>
                    <select
                        class="form-control @error('preferred_area_id') is-invalid @enderror"
                        id="preferred_area_id"
                        name="preferred_area_id"
                        required
                        @error('preferred_area_id') aria-describedby="preferred_area_id-error" aria-invalid="true" @enderror
                    >
                        <option value="">Выберите направление</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected((string) old('preferred_area_id') === (string) $area->id)>
                                {{ $area->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('preferred_area_id')
                        <div class="field-error" id="preferred_area_id-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <fieldset class="form-group" style="border:0; padding:0; margin:0;">
                <legend class="form-label">Формат участия *</legend>
                <div class="choice-group">
                    <label class="choice-label">
                        <input
                            type="radio"
                            name="participation_format"
                            value="individual"
                            required
                            @checked(old('participation_format', 'individual') === 'individual')
                        >
                        <span>Индивидуальное участие</span>
                    </label>
                    <label class="choice-label">
                        <input
                            type="radio"
                            name="participation_format"
                            value="team"
                            required
                            @checked(old('participation_format') === 'team')
                        >
                        <span>Участие в составе команды</span>
                    </label>
                </div>
                @error('participation_format')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </fieldset>

            <div class="form-group">
                <label class="form-label" for="team_name">Название команды</label>
                <input
                    class="form-control @error('team_name') is-invalid @enderror"
                    id="team_name"
                    name="team_name"
                    type="text"
                    value="{{ old('team_name') }}"
                    maxlength="50"
                    placeholder="Заполните, если выбираете участие в составе команды"
                    @error('team_name') aria-describedby="team_name-error" aria-invalid="true" @enderror
                >
                @error('team_name')
                    <div class="field-error" id="team_name-error">{{ $message }}</div>
                @enderror
            </div>

            <fieldset class="form-group" style="border:0; padding:0; margin:0;">
                <legend class="form-label">Удобное время для участия *</legend>
                <div class="choice-group">
                    @foreach ($timeOptions as $opt)
                        <label class="choice-label">
                            <input
                                type="checkbox"
                                name="preferred_times[]"
                                value="{{ $opt }}"
                                @checked(in_array($opt, (array) old('preferred_times', []), true))
                            >
                            <span>{{ $opt }}</span>
                        </label>
                    @endforeach
                </div>
                @error('preferred_times')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </fieldset>

            <div class="form-group">
                <label class="form-label" for="comment">Комментарий</label>
                <textarea
                    class="form-control @error('comment') is-invalid @enderror"
                    id="comment"
                    name="comment"
                    rows="3"
                    maxlength="1000"
                    placeholder="Расскажите о своём опыте или пожеланиях (необязательно)"
                    @error('comment') aria-describedby="comment-error" aria-invalid="true" @enderror
                >{{ old('comment') }}</textarea>
                @error('comment')
                    <div class="field-error" id="comment-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="choice-label">
                    <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                    <span>Я согласен(на) на обработку персональных данных *</span>
                </label>
                @error('consent')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <button class="btn btn-primary" type="submit">Отправить заявку</button>
            </div>
        </form>
    </section>
@endauth
@endsection
