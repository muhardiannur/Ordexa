<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Masa coba kini dihitung sejak akun aktif, bukan sejak POS terhubung. Yang belum punya tanggal mulai dihitung hari ini. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('subscriptions')->where('masa_coba', true)->where('status', 'aktif')->whereNull('tanggal_berakhir')->update([
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_berakhir' => today()->addDays(14)->toDateString(),
        ]);
    }

    // Tanggal yang sudah diisi dibiarkan.
    public function down(): void {}
};
