<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Skema: docs/data-dan-status.md 1. Daftar kategori menu per tenant, supaya kategori bisa ada sebelum punya menu. */
return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per kategori; menu tetap menyimpan nama kategorinya sebagai teks.
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->foreignId('id_tenant')->constrained('tenants', 'id_tenant')->restrictOnDelete();
            $table->string('nama', 100);
            $table->timestamps();

            $table->unique(['id_tenant', 'nama']);
        });

        // Kategori yang sudah dipakai menu dibuatkan barisnya; beda huruf besar kecil dianggap sama.
        $sudah = [];

        foreach (DB::table('menus')->select('id_tenant', 'kategori')->distinct()->orderBy('kategori')->get() as $baris) {
            $kunci = $baris->id_tenant.'|'.mb_strtolower($baris->kategori);

            if (isset($sudah[$kunci])) {
                continue;
            }

            $sudah[$kunci] = true;
            DB::table('menu_categories')->insert([
                'id_tenant' => $baris->id_tenant,
                'nama' => $baris->kategori,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_categories');
    }
};
