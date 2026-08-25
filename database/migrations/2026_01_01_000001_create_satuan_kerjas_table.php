<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('kode_satker', 10)->unique(); // contoh: 9208 (Sorong Selatan)
            $table->string('nama_satker'); // contoh: BPS Kabupaten Sorong Selatan
            $table->string('alamat')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satuan_kerjas');
    }
};
