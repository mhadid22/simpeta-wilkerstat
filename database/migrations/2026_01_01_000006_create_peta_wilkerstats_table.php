<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peta_wilkerstats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_id')
                ->constrained('wilayahs')->cascadeOnDelete(); // wilayah level desa, untuk filter dropdown

            // Tautan opsional ke SubSLS spesifik (peta biasanya per-SubSLS, contoh file *_WSS.jpg)
            $table->foreignId('master_sub_sls_id')->nullable()
                ->constrained('master_sub_sls')->nullOnDelete();
            $table->string('idsubsls', 20)->nullable()->index(); // disimpan juga sebagai teks untuk kemudahan pencarian

            $table->string('nama_kegiatan')->nullable(); // contoh: WSS, SE2026, Susenas 2026
            $table->string('nama_file');
            $table->string('path_file'); // relatif terhadap storage/app/private
            $table->enum('jenis_file', ['jpeg', 'pdf', 'mfd'])->default('jpeg');
            $table->year('tahun');
            $table->enum('semester', ['1', '2']);
            $table->foreignId('uploaded_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tahun', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peta_wilkerstats');
    }
};
