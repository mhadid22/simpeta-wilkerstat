<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_file_desas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_id')
                ->constrained('wilayahs')->cascadeOnDelete(); // wilayah level desa

            // Kolom mengikuti persis struktur export MFD dari BPS (mfd_25_2_9203.xlsx)
            $table->string('iddesa', 15)->index(); // kode desa 10 digit, contoh: 9203010001
            $table->unsignedTinyInteger('kdkab');
            $table->string('nmkab');
            $table->unsignedSmallInteger('kdkec');
            $table->string('nmkec');
            $table->unsignedSmallInteger('kddesa');
            $table->string('nmdesa');
            $table->unsignedTinyInteger('klas')->nullable();          // klasifikasi desa/kelurahan
            $table->string('status_desa', 30)->nullable();
            $table->string('status_pem', 30)->nullable();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->unsignedInteger('jml_subsls')->default(0);
            $table->unsignedInteger('jml_sls')->default(0);
            $table->unsignedInteger('jml_nonsls')->default(0);
            $table->unsignedInteger('jml_bs')->nullable();

            // Periode data, dipakai untuk filter tahun & semester di halaman MFD
            $table->year('tahun');
            $table->enum('semester', ['1', '2']);

            $table->foreignId('updated_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['iddesa', 'tahun', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_file_desas');
    }
};
