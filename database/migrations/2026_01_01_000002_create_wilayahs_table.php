<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayahs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_wilayah', 20)->unique(); // contoh: 92.08.010.2001
            $table->string('nama_wilayah');
            $table->enum('level', ['kabupaten', 'kecamatan', 'desa', 'sls']);
            $table->foreignId('parent_id')->nullable()
                ->constrained('wilayahs')->nullOnDelete();
            $table->timestamps();

            $table->index('level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayahs');
    }
};
