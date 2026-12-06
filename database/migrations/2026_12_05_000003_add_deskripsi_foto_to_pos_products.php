<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Deskripsi dan tautan foto produk Pawoon, dipakai melengkapi menu (docs/data-dan-status.md 1). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            $table->text('deskripsi')->nullable()->after('nama');
            $table->string('url_foto', 500)->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            $table->dropColumn(['deskripsi', 'url_foto']);
        });
    }
};
