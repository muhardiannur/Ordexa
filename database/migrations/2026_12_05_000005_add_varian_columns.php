<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Satu menu dengan pilihan varian: varian mencatat induknya, opsi mencatat produk variannya (KT-21). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            $table->string('id_induk_pos', 64)->nullable()->after('id_produk_pos');
        });

        Schema::table('menu_option_groups', function (Blueprint $table) {
            $table->boolean('dari_varian')->default(false)->after('id_grup_pos');
        });

        Schema::table('menu_options', function (Blueprint $table) {
            $table->string('id_produk_pos', 64)->nullable()->after('id_opsi_pos');
        });
    }

    public function down(): void
    {
        Schema::table('pos_products', fn (Blueprint $table) => $table->dropColumn('id_induk_pos'));
        Schema::table('menu_option_groups', fn (Blueprint $table) => $table->dropColumn('dari_varian'));
        Schema::table('menu_options', fn (Blueprint $table) => $table->dropColumn('id_produk_pos'));
    }
};
