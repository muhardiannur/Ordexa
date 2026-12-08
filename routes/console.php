<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Jadwal. Lokal: php artisan schedule:work. Server: cron "* * * * * php artisan schedule:run".
 * Command Sprint 4 (PollPosTransactions, CheckSubscriptionStatus) didaftarkan di sini saat dibuat.
 */
Schedule::command('auth:clear-resets')->daily();
Schedule::command('ordexa:perpanjang-token-pos')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
// C-08: pesanan QRIS yang dibiarkan melewati batas waktu menjadi Dibatalkan.
Schedule::command('ordexa:batalkan-pesanan')->everyMinute()->withoutOverlapping();
