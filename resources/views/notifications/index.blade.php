@extends('layouts.app')

@section('title', 'Уведомления — EcoCity')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
    <h1 style="margin:0;">Уведомления</h1>
    @if ($notifications->isNotEmpty())
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn btn-secondary" type="submit">Отметить все прочитанными</button>
        </form>
    @endif
</div>

@if ($notifications->isEmpty())
    <div class="panel">
        <p class="muted" style="margin:0;">У вас пока нет уведомлений.</p>
    </div>
@else
    <div class="form-stack">
        @foreach ($notifications as $notification)
            <article class="panel" style="margin-bottom:0; {{ $notification->read_at === null ? 'border-left: 5px solid var(--color-deep-green);' : '' }}">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem;">
                    <div>
                        <h2 style="font-size:1.05rem; margin-bottom:0.25rem;">
                            {{ $notification->data['title'] ?? 'Уведомление' }}
                            @if ($notification->read_at === null)
                                <span class="badge badge-warning">Новое</span>
                            @endif
                        </h2>
                        <p style="margin:0 0 0.5rem;">{{ $notification->data['message'] ?? '' }}</p>
                        <div class="muted" style="font-size:0.85rem;">
                            {{ \App\Support\DateTimeHelper::format($notification->created_at) }}
                            @if (! empty($notification->data['url']))
                                · <a href="{{ $notification->data['url'] }}">Перейти</a>
                            @endif
                        </div>
                    </div>

                    @if ($notification->read_at === null)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button class="btn btn-primary btn-sm" type="submit">Прочитано</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    {{ $notifications->links() }}
@endif
@endsection
