<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda produk yang tidak ada lagi di Pawoon (docs/data-dan-status.md 1). TBD: KT-22. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            $table->dateTime('hilang_sejak')->nullable()->after('produk_baru');
        });
    }

    public function down(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            $table->dropColumn('hilang_sejak');
        });
    }
};
