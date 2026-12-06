<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Opsi Tambahan Pawoon: penanda di produk dan nomor asal di grup serta opsi (docs/data-dan-status.md 1). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            $table->boolean('punya_opsi')->default(false)->after('punya_varian');
        });

        // Disimpan supaya opsi bisa dikirim balik sebagai opsi asli Pawoon saat pesanan dikirim.
        Schema::table('menu_option_groups', function (Blueprint $table) {
            $table->string('id_grup_pos', 64)->nullable()->after('id_menu');
        });

        Schema::table('menu_options', function (Blueprint $table) {
            $table->string('id_opsi_pos', 64)->nullable()->after('id_grup');
        });
    }

    public function down(): void
    {
        Schema::table('pos_products', fn (Blueprint $table) => $table->dropColumn('punya_opsi'));
        Schema::table('menu_option_groups', fn (Blueprint $table) => $table->dropColumn('id_grup_pos'));
        Schema::table('menu_options', fn (Blueprint $table) => $table->dropColumn('id_opsi_pos'));
    }
};
