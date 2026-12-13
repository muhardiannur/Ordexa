<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Jadwal. Lokal: php artisan schedule:work. Server: cron "* * * * * php artisan schedule:run".
 * Jadwal per 5 detik butuh schedule:run yang berjalan tiap menit (cron) atau schedule:work.
 */
Schedule::command('auth:clear-resets')->daily();
Schedule::command('ordexa:perpanjang-token-pos')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
// C-08: pesanan QRIS yang dibiarkan melewati batas waktu menjadi Dibatalkan.
Schedule::command('ordexa:batalkan-pesanan')->everyMinute()->withoutOverlapping();
// POS-12: baca status pesanan dari POS; interval per tenant diatur command (KT-44).
Schedule::command('ordexa:baca-transaksi-pos')->everyFiveSeconds()->withoutOverlapping();
// AKN-6: evaluasi langganan (Aktif, Masa Tenggang, Berakhir) dan pengingat Owner.
Schedule::command('ordexa:periksa-langganan')->dailyAt('01:00')->withoutOverlapping();
// T-15: pengingat harian untuk menu yang belum terhubung ke produk POS.
Schedule::command('ordexa:ingatkan-menu-belum-terhubung')->dailyAt('09:00')->withoutOverlapping();
// KT-117: salin stok produk dari POS supaya menu yang stoknya habis langsung dikunci.
Schedule::command('ordexa:baca-stok-pos')->everyFifteenSeconds()->withoutOverlapping();
