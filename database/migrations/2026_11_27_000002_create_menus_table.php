<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id('id_menu');
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->string('nama_menu', 150);
            $table->text('deskripsi')->nullable();
            $table->string('kategori', 100);
            $table->unsignedBigInteger('harga');
            $table->string('foto')->nullable();
            $table->boolean('tersedia')->default(true);
            $table->timestamps();

            $table->index(['id_tenant', 'kategori', 'nama_menu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
