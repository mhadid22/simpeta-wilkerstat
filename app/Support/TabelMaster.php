<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\Facades\DataTables;

/** DataTables server-side untuk halaman Master. */
class TabelMaster
{
    /**
     * @param Builder $query
     * @param array<string, string> $cari kolom yang bisa dicari => ekspresi SQL (bukan dari pengguna)
     * @param list<string> $lainnya kolom lain yang bisa diurutkan
     */
    public static function buat($query, array $cari, array $lainnya): DataTableAbstract
    {
        $kolom = [...array_keys($cari), ...$lainnya];

        // whitelist: nama kolom datang dari browser. Tanpa ini kolom seperti nama_ketua bisa
        // ditebak isinya lewat pencarian walau tidak pernah dikirim.
        $tabel = DataTables::of($query)->whitelist($kolom)->only($kolom);

        foreach ($cari as $nama => $sql) {
            $tabel->filterColumn($nama, fn ($q, $kata) => $q->whereRaw("{$sql} LIKE ?", ['%'.addcslashes($kata, '\\%_').'%']))
                ->orderColumn($nama, "{$sql} \$1");
        }

        return $tabel;
    }

    /** Pasangan SQL dari LabelKode, supaya pencarian cocok dengan kode, nama, maupun label utuh. */
    public static function sqlLabel(string $kolomKode, int $mulai, int $digit, string $kolomNama): string
    {
        return "CONCAT('[', SUBSTR({$kolomKode}, {$mulai}, {$digit}), '] ', {$kolomNama})";
    }
}
