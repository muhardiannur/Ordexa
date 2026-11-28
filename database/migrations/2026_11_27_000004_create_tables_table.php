<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->id('id_meja');
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->string('nomor_meja', 50); // nama tampil, mis. "Meja 13"
            $table->string('kode_qr', 32)->unique();
            $table->timestamps();

            $table->unique(['id_tenant', 'nomor_meja']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
