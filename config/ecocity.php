<?php

/*
 * Все параметры бизнеса EcoCity.
 * Поведение меняется только этим конфигом — без хардкода в коде (п. 2.3 задания).
 */
return [
    'min_team_size' => 2,
    'max_team_size' => 10,

    'invite_ttl_hours' => 72,
    'invite_max_uses' => 5,

    'reapply_cooldown_hours' => 24,

    'volunteer_form_rate_limit' => 3,
    'login_max_attempts' => 5,

    'stats_cache_minutes' => 10,

    // Топ волонтёров в отчётах (п. 10).
    'reports_top_count' => 10,
];
