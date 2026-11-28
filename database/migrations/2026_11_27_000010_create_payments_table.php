<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('id_pembayaran');
            // Merujuk orders.id_pesanan atau subscriptions.id_langganan sesuai jenis_pembayaran.
            $table->unsignedBigInteger('id_pesanan_atau_langganan');
            $table->enum('jenis_pembayaran', ['pesanan', 'langganan']);
            $table->enum('metode', ['qris', 'tunai']);
            $table->string('status_pembayaran', 20)->default('menunggu')->index();
            $table->unsignedBigInteger('jumlah');
            $table->string('referensi_gateway', 64)->nullable()->unique(); // order ID Midtrans; tunai: null
            $table->dateTime('waktu_kedaluwarsa')->nullable();
            $table->dateTime('waktu_bayar')->nullable();
            $table->timestamps();

            $table->index(['jenis_pembayaran', 'id_pesanan_atau_langganan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
