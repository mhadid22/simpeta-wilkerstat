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

            // Kolom mengikuti persis struktur export Master SubSLS dari BPS (msubsls_25_2_9203.xlsx)
            $table->string('idsubsls', 20)->index(); // kode 16 digit, contoh: 9203010001000100
            $table->string('nmsls');
            $table->string('nama_ketua')->nullable();
            $table->string('jenis', 20)->nullable();
            $table->string('kdsls', 10)->nullable();
            $table->string('kdsubsls', 10)->nullable();
            $table->unsignedTinyInteger('klas')->nullable();
            $table->unsignedInteger('jumlah_kk')->default(0);
            $table->unsignedInteger('jumlah_bstt')->default(0);
            $table->unsignedInteger('jumlah_bsbtt')->default(0);
            $table->unsignedInteger('jumlah_bsttk')->default(0);
            $table->unsignedInteger('jumlah_bku')->default(0);
            $table->unsignedInteger('jumlah_usaha')->default(0);
            $table->unsignedInteger('jumlah_muatan')->default(0);
            $table->unsignedTinyInteger('dominan')->nullable();
            $table->timestamps();

            $table->unique(['idsubsls', 'master_file_desa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_sub_sls');
    }
};
