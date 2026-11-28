<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Jadwal. Lokal: php artisan schedule:work. Server: cron "* * * * * php artisan schedule:run".
 * Command Sprint 2 dan 4 (RefreshPosTokens, PollPosTransactions, CheckSubscriptionStatus)
 * didaftarkan di sini saat dibuat.
 */
Schedule::command('auth:clear-resets')->daily();
Schedule::command('queue:prune-failed --hours=168')->daily();
