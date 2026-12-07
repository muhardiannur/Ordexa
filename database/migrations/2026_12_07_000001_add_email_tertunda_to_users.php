<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** T-16: email masuk baru yang menunggu konfirmasi (docs/data-dan-status.md 1, KT-118). */
return new class extends Migration
{
    // Kolom kosong berarti tidak ada penggantian email yang sedang menunggu.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_tertunda')->nullable()->after('email');
        });
    }

    // Kembalikan tabel ke bentuk sebelum fitur ini.
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_tertunda');
        });
    }
};
