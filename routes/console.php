<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan otomatis harian (docs/erd/16-cadangan-pemulihan.md). Di hosting perlu cron "php artisan schedule:run" tiap menit.
Schedule::command('silakes:backup --scheduled')->dailyAt('01:00')->withoutOverlapping();
