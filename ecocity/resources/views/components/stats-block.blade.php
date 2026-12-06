@props(['stats', 'heading' => 'EcoCity в цифрах'])

<section class="section section-mint" aria-labelledby="stats-block-heading">
    <div class="container">
        <h2 id="stats-block-heading">{{ $heading }}</h2>
        <div class="grid grid-4">
            <div class="stat-card">
                <div class="stat-value">{{ number_format($stats['users'], 0, ',', ' ') }}</div>
                <div class="stat-label">активных волонтёров</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($stats['teams'], 0, ',', ' ') }}</div>
                <div class="stat-label">действующих команд</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($stats['completed_events'], 0, ',', ' ') }}</div>
                <div class="stat-label">завершённых мероприятий</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($stats['attended_volunteers'], 0, ',', ' ') }}</div>
                <div class="stat-label">участий на акциях</div>
            </div>
        </div>
    </div>
</section>
