<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kolom tambahan Sprint 2: docs/data-dan-status.md 1 (KT-88, KT-101). */
return new class extends Migration
{
    public function up(): void
    {
        // Nama disimpan bersama ID supaya kartu T-04 tetap terisi tanpa memanggil Pawoon.
        Schema::table('pos_integrations', function (Blueprint $table) {
            $table->string('nama_tipe_penjualan_pos', 150)->nullable()->after('id_tipe_penjualan_pos');
            $table->string('nama_metode_bayar_qris_pos', 150)->nullable()->after('id_metode_bayar_qris_pos');
        });

        // Diisi sekali saat lima langkah onboarding pertama kali selesai.
        Schema::table('tenants', function (Blueprint $table) {
            $table->dateTime('setup_selesai_pada')->nullable()->after('id_paket');
        });
    }

    public function down(): void
    {
        Schema::table('pos_integrations', function (Blueprint $table) {
            $table->dropColumn(['nama_tipe_penjualan_pos', 'nama_metode_bayar_qris_pos']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('setup_selesai_pada');
        });
    }
};
