<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id('id_item_pesanan');
            $table->foreignId('id_pesanan')->constrained('orders', 'id_pesanan')->cascadeOnDelete();
            $table->foreignId('id_menu')->nullable()->constrained('menus', 'id_menu')->nullOnDelete();
            // Salinan saat dipesan, supaya struk lama tetap benar walau menu diubah atau dihapus.
            $table->string('nama_menu', 150);
            $table->unsignedSmallInteger('jumlah');
            $table->unsignedBigInteger('harga_satuan'); // sudah termasuk tambahan harga opsi
            $table->json('opsi_terpilih')->nullable(); // [{nama_grup, nama_opsi, tambahan_harga}]
            $table->string('catatan_item')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
