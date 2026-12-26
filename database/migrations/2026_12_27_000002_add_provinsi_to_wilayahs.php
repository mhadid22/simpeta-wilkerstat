<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baris provinsi diisi oleh `php artisan import:wilkerstat` karena namanya hanya ada di file MFD.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wilayahs', function (Blueprint $table) {
            $table->enum('level', ['provinsi', 'kabupaten', 'kecamatan', 'desa', 'sls'])->change();
        });
    }

    public function down(): void
    {
        DB::table('wilayahs')->where('level', 'provinsi')->delete(); // parent_id kabupaten menjadi null

        Schema::table('wilayahs', function (Blueprint $table) {
            $table->enum('level', ['kabupaten', 'kecamatan', 'desa', 'sls'])->change();
        });
    }
};
