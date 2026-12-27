<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Jenis NonSLS periode 2026 panjangnya sampai 22 huruf. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_sub_sls', fn (Blueprint $table) => $table->string('jenis', 30)->nullable()->change());
    }

    public function down(): void
    {
        // Ukuran lama tidak muat lagi: biarkan 30 daripada memotong data
        if (DB::table('master_sub_sls')->whereRaw('CHAR_LENGTH(jenis) > 20')->exists()) {
            return;
        }

        Schema::table('master_sub_sls', fn (Blueprint $table) => $table->string('jenis', 20)->nullable()->change());
    }
};
