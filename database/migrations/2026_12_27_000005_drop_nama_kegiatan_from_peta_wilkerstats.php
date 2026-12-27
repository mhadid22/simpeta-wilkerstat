<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Peta dikenali dari kode SubSLS dan periodenya, jadi nama kegiatan tidak dipakai lagi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peta_wilkerstats', fn (Blueprint $table) => $table->dropColumn('nama_kegiatan'));
    }

    public function down(): void
    {
        Schema::table('peta_wilkerstats', fn (Blueprint $table) => $table->string('nama_kegiatan')->nullable()->after('idsubsls'));
    }
};
