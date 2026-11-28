<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id('id_langganan');
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->foreignId('id_paket')->constrained('subscription_plans', 'id_paket')->restrictOnDelete();
            // Kosong selama status 'menunggu' (belum dibayar).
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berakhir')->nullable()->index();
            $table->enum('status', ['menunggu', 'aktif', 'masa_tenggang', 'berakhir'])->default('menunggu');
            $table->timestamps();

            $table->index(['id_tenant', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
