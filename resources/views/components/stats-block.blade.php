{{-- Блок «EcoCity в цифрах» (п. 4): один и тот же компонент на главной и /about. --}}
<section class="stats-block" aria-labelledby="stats-heading">
    <h2 id="stats-heading">EcoCity в цифрах</h2>
    <dl class="stats-grid">
        <div class="stats-item">
            <dt>Волонтёров</dt>
            <dd>{{ number_format($stats['volunteers'], 0, ' ', ' ') }}</dd>
        </div>
        <div class="stats-item">
            <dt>Активных команд</dt>
            <dd>{{ number_format($stats['teams'], 0, ' ', ' ') }}</dd>
        </div>
        <div class="stats-item">
            <dt>Завершённых мероприятий</dt>
            <dd>{{ number_format($stats['completed_events'], 0, ' ', ' ') }}</dd>
        </div>
        <div class="stats-item">
            <dt>Присутствовавших</dt>
            <dd>{{ number_format($stats['attendees'], 0, ' ', ' ') }}</dd>
        </div>
    </dl>
</section>
