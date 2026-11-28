<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->string('id_produk_pos', 64); // id produk Pawoon
            $table->string('nama', 200);
            $table->string('sku', 100)->nullable();
            $table->unsignedBigInteger('harga')->default(0);
            $table->string('id_kategori_pos', 64)->nullable();
            $table->string('nama_kategori', 100)->nullable();
            $table->boolean('punya_varian')->default(false);
            $table->boolean('produk_baru')->default(false);
            $table->dateTime('diperbarui_pos')->nullable();
            $table->dateTime('waktu_impor')->nullable();
            $table->timestamps();

            $table->unique(['id_tenant', 'id_produk_pos']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_products');
    }
};
