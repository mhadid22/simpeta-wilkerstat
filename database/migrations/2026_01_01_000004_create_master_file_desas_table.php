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
            $table->string('kode_desa', 20);
            $table->string('nama_desa');
            $table->unsignedInteger('jumlah_sls')->default(0);
            $table->unsignedInteger('jumlah_kk')->default(0);
            $table->year('tahun');
            $table->enum('semester', ['1', '2']);
            $table->foreignId('updated_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kode_desa', 'tahun', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_file_desas');
    }
};
