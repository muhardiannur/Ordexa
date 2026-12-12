<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Masa coba gratis 14 hari (11 Des 2026). Menggantikan paket Gratis yang sempat dipakai di komputer pengembang. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            // Benar untuk masa coba gratis.
            $table->boolean('masa_coba')->default(false);
            // Outlet Pawoon yang dipakai mencoba, supaya satu outlet hanya bisa mencoba sekali.
            $table->string('outlet_coba', 64)->nullable()->index();
        });

        $gratis = DB::table('subscription_plans')->where('nama_paket', 'Gratis')->where('harga', 0)->value('id_paket');
        $basic = DB::table('subscription_plans')->where('nama_paket', 'Basic')->value('id_paket');

        if ($gratis === null || $basic === null) {
            return;
        }

        // Pemakai paket Gratis pindah ke masa coba dengan fitur Basic; yang POS-nya sudah terhubung mulai hari ini.
        foreach (DB::table('subscriptions')->where('id_paket', $gratis)->get() as $l) {
            $terhubung = DB::table('pos_integrations')->where('id_tenant', $l->id_tenant)->where('status_koneksi', 'terhubung')->value('id_outlet_pos');
            DB::table('subscriptions')->where('id_langganan', $l->id_langganan)->update([
                'id_paket' => $basic,
                'masa_coba' => true,
                'outlet_coba' => $terhubung,
                'tanggal_berakhir' => $l->tanggal_berakhir ?? ($terhubung ? today()->addDays(14)->toDateString() : null),
            ]);
        }
        DB::table('tenants')->where('id_paket', $gratis)->update(['id_paket' => $basic]);

        // Baris Gratis kembali menjadi Starter, atau dihapus bila Starter masih ada.
        if (DB::table('subscription_plans')->where('nama_paket', 'Starter')->exists()) {
            DB::table('subscription_plans')->where('nama_paket', 'Starter')->update(['status_paket' => 'aktif']);
            DB::table('subscription_plans')->where('id_paket', $gratis)->delete();

            return;
        }

        DB::table('subscription_plans')->where('id_paket', $gratis)->update([
            'nama_paket' => 'Starter',
            'harga' => 99000,
            'deskripsi' => 'Untuk usaha yang baru mencoba pemesanan mandiri.',
            'batas_fitur' => json_encode(['maks_menu' => 20, 'maks_meja' => 8, 'integrasi_pos' => true, 'laporan_penjualan' => true, 'ekspor' => false]),
        ]);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['outlet_coba']);
            $table->dropColumn(['masa_coba', 'outlet_coba']);
        });
    }
};
