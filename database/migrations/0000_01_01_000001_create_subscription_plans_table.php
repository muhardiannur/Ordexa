<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id('id_paket');
            $table->string('nama_paket', 100)->unique();
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('harga'); // rupiah utuh
            // {maks_menu, maks_meja (null = tanpa batas), integrasi_pos, laporan_penjualan, ekspor}. TBD: KT-28
            $table->json('batas_fitur');
            $table->unsignedSmallInteger('durasi')->default(1); // bulan
            $table->string('status_paket', 20)->default('aktif');
            $table->boolean('populer')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
