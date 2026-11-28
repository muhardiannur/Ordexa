<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->foreignId('id_pesanan')->constrained('orders', 'id_pesanan')->cascadeOnDelete();
            $table->string('jenis_aksi', 30);
            $table->string('status', 20);
            $table->unsignedSmallInteger('jumlah_percobaan')->default(1);
            $table->text('pesan_galat')->nullable(); // tanpa kredensial, token, atau header Authorization
            $table->dateTime('waktu')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
