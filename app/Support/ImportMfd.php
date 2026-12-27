<?php

namespace App\Support;

use App\Models\MasterFileDesa;
use Illuminate\Support\Facades\DB;

/**
 * File Master File Desa hanya melengkapi desa yang sudah dibentuk ImportSubSls. Desa tidak pernah
 * dibuat atau dihapus di sini: menghapus desa ikut menghapus SubSLS di bawahnya.
 */
class ImportMfd extends ImportMaster
{
    public const JENIS = self::MFD;

    public const KUNCI = 'iddesa';

    protected const DIGIT = 10;

    /** Kolom jml_* yang kadang ikut di file diabaikan; jumlahnya dihitung dari file SubSLS. */
    public const WAJIB = ['semester', 'iddesa', 'nmkec', 'nmdesa', 'status_desa', 'status_pem'];

    protected const KOLOM = [
        'nmkec' => ['teks', 255], 'nmdesa' => ['teks', 255],
        'status_desa' => ['teks', 30], 'status_pem' => ['teks', 30], 'klas' => ['angka?', 255],
        'latitude' => ['desimal?', 90], 'longitude' => ['desimal?', 180],
    ];

    /** @var array<string, array<string, int>> periode => iddesa yang punya SubSLS */
    private array $desa = [];

    public function periodeAda(int $tahun, string $semester): bool
    {
        return MasterFileDesa::where('tahun', $tahun)->where('semester', $semester)->whereNotNull('status_desa')->exists();
    }

    protected function periksaKode(string $per, string $kode, array $b): ?array
    {
        if ($salah = parent::periksaKode($per, $kode, $b)) {
            return $salah;
        }

        $this->desa[$per] ??= MasterFileDesa::where(array_combine(['tahun', 'semester'], self::pecah($per)))
            ->whereHas('subSls')->pluck('id', 'iddesa')->all();

        return isset($this->desa[$per][$kode]) ? null
            : ['Desa tidak ada di Master SubSLS', 'Desa tidak ada di Master SubSLS periode ini'];
    }

    public function ringkas(int $tahun, string $semester, array $baris): array
    {
        $beda = self::bandingkan(self::desaLama($tahun, $semester), $baris);

        return [
            'baru' => count($beda['baru']), // selalu 0, kecuali desanya dihapus setelah file diperiksa
            'berubah' => count($beda['berubah']),
            'tetap' => count($baris) - count($beda['baru']) - count($beda['berubah']),
            'hapus' => 0,
            'daftar_tanpa_mfd' => $beda['hapus']->pluck('iddesa')->all(),
        ];
    }

    public function terapkan(int $tahun, string $semester, array $baris, bool $hapus = false, ?int $userId = null): void
    {
        DB::transaction(function () use ($tahun, $semester, $baris, $userId) {
            self::simpanWilayah($tahun, $semester, $baris);

            foreach (self::bandingkan(self::desaLama($tahun, $semester), $baris)['berubah'] as $kode) {
                MasterFileDesa::where('iddesa', $kode)->where('tahun', $tahun)->where('semester', $semester)
                    ->update($baris[$kode] + ['updated_by' => $userId]);
            }
        });
    }
}
