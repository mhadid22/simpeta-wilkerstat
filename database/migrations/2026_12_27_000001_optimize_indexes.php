<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SQLite tidak membuat index otomatis untuk foreign key, sehingga relasi
 * selama ini dibaca dengan full table scan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wilayahs', function (Blueprint $table) {
            $table->index('parent_id');
            $table->index(['level', 'nama_wilayah']); // dropdown desa, urut nama
            $table->dropIndex(['level']);             // tercakup index di atas
        });

        Schema::table('master_file_desas', function (Blueprint $table) {
            $table->index('wilayah_id');
            $table->index(['tahun', 'semester', 'iddesa']); // filter + urutan bawaan tabel MFD
            $table->dropIndex(['iddesa']);                  // tercakup unique (iddesa, tahun, semester)
        });

        Schema::table('master_sub_sls', function (Blueprint $table) {
            $table->index(['master_file_desa_id', 'jumlah_kk']); // covering untuk count & sum KK
            $table->dropIndex(['idsubsls']);                     // tercakup unique (idsubsls, master_file_desa_id)
        });

        Schema::table('peta_wilkerstats', function (Blueprint $table) {
            $table->index(['wilayah_id', 'created_at']);
            $table->index('created_at'); // "peta terbaru" di beranda
            $table->index('master_sub_sls_id');
        });
    }

    public function down(): void
    {
        // MySQL menolak menghapus index terakhir yang menopang foreign key, jadi
        // index bawaan foreign key dikembalikan lebih dulu.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach ([
                'wilayahs' => ['parent_id'],
                'master_file_desas' => ['wilayah_id'],
                'master_sub_sls' => ['master_file_desa_id'],
                'peta_wilkerstats' => ['wilayah_id', 'master_sub_sls_id'],
            ] as $tabel => $kolom) {
                Schema::table($tabel, function (Blueprint $table) use ($tabel, $kolom) {
                    foreach ($kolom as $k) {
                        $table->index($k, "{$tabel}_{$k}_foreign");
                    }
                });
            }
        }

        Schema::table('peta_wilkerstats', function (Blueprint $table) {
            $table->dropIndex(['wilayah_id', 'created_at']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['master_sub_sls_id']);
        });

        Schema::table('master_sub_sls', function (Blueprint $table) {
            $table->index('idsubsls');
            $table->dropIndex(['master_file_desa_id', 'jumlah_kk']);
        });

        Schema::table('master_file_desas', function (Blueprint $table) {
            $table->index('iddesa');
            $table->dropIndex(['wilayah_id']);
            $table->dropIndex(['tahun', 'semester', 'iddesa']);
        });

        Schema::table('wilayahs', function (Blueprint $table) {
            $table->index('level');
            $table->dropIndex(['parent_id']);
            $table->dropIndex(['level', 'nama_wilayah']);
        });
    }
};
