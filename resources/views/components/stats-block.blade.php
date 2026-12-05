@props(['stats'])

<section class="section section-mint" aria-labelledby="stats-heading">
    <div class="container">
        <h2 id="stats-heading">EcoCity в цифрах</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value">{{ $stats['volunteers_count'] }}</div>
                <div class="stat-label">зарегистрированных волонтёров</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $stats['teams_count'] }}</div>
                <div class="stat-label">активных команд</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $stats['completed_events_count'] }}</div>
                <div class="stat-label">завершённых мероприятий</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $stats['attended_participants_count'] }}</div>
                <div class="stat-label">участий волонтёров подтверждено</div>
            </div>
        </div>
    </div>
</section>
