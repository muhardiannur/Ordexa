<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_integrations', function (Blueprint $table) {
            $table->id('id_integrasi');
            $table->foreignId('id_tenant')->unique()->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->string('penyedia_pos', 30)->default('pawoon');
            // Terenkripsi APP_KEY (cast encrypted); dikosongkan saat integrasi diputus.
            $table->text('application_id_terenkripsi')->nullable();
            $table->text('secret_key_terenkripsi')->nullable();
            $table->text('access_token_terenkripsi')->nullable();
            $table->dateTime('token_kedaluwarsa')->nullable();
            $table->string('id_outlet_pos', 64)->nullable();
            $table->string('nama_outlet_pos', 150)->nullable();
            $table->string('id_tipe_penjualan_pos', 64)->nullable();
            $table->string('id_metode_bayar_qris_pos', 64)->nullable();
            $table->string('status_koneksi', 30)->default('belum_terhubung')->index();
            $table->dateTime('terakhir_sinkron')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_integrations');
    }
};
