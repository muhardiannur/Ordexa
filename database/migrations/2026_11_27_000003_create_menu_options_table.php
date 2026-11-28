<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1 dan 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_option_groups', function (Blueprint $table) {
            $table->id('id_grup');
            $table->foreignId('id_menu')->constrained('menus', 'id_menu')->cascadeOnDelete();
            $table->string('nama_grup', 100);
            $table->boolean('wajib')->default(false);
            $table->unsignedTinyInteger('min_pilih')->default(0);
            $table->unsignedTinyInteger('maks_pilih')->default(1);
            $table->timestamps();
        });

        Schema::create('menu_options', function (Blueprint $table) {
            $table->id('id_opsi');
            $table->foreignId('id_menu')->constrained('menus', 'id_menu')->cascadeOnDelete();
            $table->foreignId('id_grup')->constrained('menu_option_groups', 'id_grup')->cascadeOnDelete();
            $table->string('nama_opsi', 100);
            $table->unsignedBigInteger('tambahan_harga')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_options');
        Schema::dropIfExists('menu_option_groups');
    }
};
