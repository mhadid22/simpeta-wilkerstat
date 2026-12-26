<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pemilihan peta sesuai sampel sekarang memakai template Excel (Unduh Batch Peta). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('sampel_kegiatans');
    }

    public function down(): void
    {
        Schema::create('sampel_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wilayah_id')->constrained('wilayahs')->cascadeOnDelete();
            $table->string('nama_kegiatan');
            $table->year('tahun');
            $table->enum('semester', ['1', '2']);
            $table->timestamps();

            $table->unique(['user_id', 'wilayah_id', 'nama_kegiatan', 'tahun', 'semester'], 'sampel_unique');
        });
    }
};
