<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stok produk Pawoon (KT-117): jumlah stok dan penanda bahwa stok membatasi penjualan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            // Benar bila stok produk dicatat di Pawoon, sehingga jumlahnya membatasi pesanan.
            $table->boolean('stok_membatasi')->default(false)->after('punya_opsi');
            // Jumlah stok terakhir dari Pawoon; kosong bila belum pernah dibaca.
            $table->integer('stok')->nullable()->after('stok_membatasi');
            $table->timestamp('stok_dibaca')->nullable()->after('stok');
        });
    }

    public function down(): void
    {
        Schema::table('pos_products', fn (Blueprint $table) => $table->dropColumn(['stok_membatasi', 'stok', 'stok_dibaca']));
    }
};
