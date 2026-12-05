<?php

use Illuminate\Support\Facades\Schedule;

// Каждый день проверяем все активные источники (задания уходят в очередь scrape).
Schedule::command('cardio:scrape')
    ->dailyAt(config('cardio.scrape.daily_at', '03:00'))
    ->timezone(config('cardio.display_timezone', 'Asia/Almaty'))
    ->withoutOverlapping()
    ->name('cardio:scrape');
