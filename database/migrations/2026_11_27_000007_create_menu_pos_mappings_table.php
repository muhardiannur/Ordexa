<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_pos_mappings', function (Blueprint $table) {
            $table->id('id_pemetaan');
            // id_tenant supaya keunikan produk berlaku per tenant dan isolasi tenant langsung.
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->foreignId('id_menu')->unique()->constrained('menus', 'id_menu')->cascadeOnDelete();
            // Sengaja tanpa foreign key: produk yang hilang di Pawoon tidak menghapus pemetaan (KT-22).
            $table->string('id_produk_pos', 64);
            $table->timestamps();

            $table->unique(['id_tenant', 'id_produk_pos']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_pos_mappings');
    }
};
