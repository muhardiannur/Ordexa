<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id('id_pesanan');
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->foreignId('id_meja')->nullable()->constrained('tables', 'id_meja')->nullOnDelete();
            $table->string('nomor_meja', 50); // salinan, tetap benar walau meja diubah atau dihapus
            $table->string('kode_pesanan', 20);
            $table->string('status_pesanan', 30)->index();
            $table->string('status_sinkron_pos', 20)->nullable();
            $table->string('id_pesanan_pos', 64)->nullable();
            $table->string('status_struk', 20)->default('menunggu');
            $table->string('email_customer');
            $table->unsignedBigInteger('total_harga');
            $table->text('catatan')->nullable();
            $table->dateTime('waktu_dibuat')->index();
            $table->timestamps();

            $table->unique(['id_tenant', 'kode_pesanan']);
            $table->unique(['id_tenant', 'id_pesanan_pos']);
            $table->index(['id_tenant', 'status_pesanan', 'waktu_dibuat']);
            $table->index(['id_tenant', 'status_sinkron_pos']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
