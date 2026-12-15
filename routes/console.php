<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Автоматическое закрытие регистрации мероприятий каждую минуту (п. 7.5).
Schedule::command('events:close-registrations')->everyMinute();
