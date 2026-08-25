<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_sub_sls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('master_file_desa_id')
                ->constrained('master_file_desas')->cascadeOnDelete();
            $table->string('kode_sls', 25);
            $table->string('nama_sls');
            $table->unsignedInteger('jumlah_kk')->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index('kode_sls');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_sub_sls');
    }
};
