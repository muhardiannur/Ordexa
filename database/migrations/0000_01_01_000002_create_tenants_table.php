<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id('id_tenant');
            $table->string('nama_usaha', 150);
            $table->string('slug', 100)->unique(); // dipakai di URL /{tenant} (KT-19)
            $table->string('logo')->nullable();
            $table->text('alamat')->nullable();
            $table->json('jam_operasional')->nullable();
            $table->string('status', 30)->default('menunggu_pembayaran')->index();
            $table->text('catatan')->nullable(); // alasan tangguhkan/nonaktifkan, opsional (KT-16)
            $table->foreignId('id_paket')->nullable()->constrained('subscription_plans', 'id_paket')->restrictOnDelete();
            $table->unsignedInteger('nomor_pesanan_terakhir')->default(0); // ODX-NNNN per tenant
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
