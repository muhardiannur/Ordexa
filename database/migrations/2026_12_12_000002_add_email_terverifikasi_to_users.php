<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// P-02 verifikasi email: kapan pemilik akun membuktikan emailnya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('email_terverifikasi_pada')->nullable()->after('email');
        });

        // Akun yang sudah ada dianggap terverifikasi supaya tidak tertahan.
        DB::table('users')->update(['email_terverifikasi_pada' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_terverifikasi_pada');
        });
    }
};
