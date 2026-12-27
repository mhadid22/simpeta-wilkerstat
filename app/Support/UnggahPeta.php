<?php

namespace App\Support;

use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use Illuminate\Http\UploadedFile;

/** Aturan nama, batas, dan pencocokan periode untuk unggah peta. Dipakai tahap periksa dan peta.store. */
class UnggahPeta
{
    public const EKSTENSI = ['jpg', 'jpeg', 'png', 'pdf'];

    /** Batas per berkas. Mengikuti batas PHP bila server diatur lebih kecil daripada config. */
    public static function maksKb(): int
    {
        return (int) min(config('atlas.unggah_peta.maks_mb') * 1024, floor(UploadedFile::getMaxFilesize() / 1024));
    }

    public static function maksTeks(): string
    {
        return str_replace('.', ',', (string) round(self::maksKb() / 1024, 1)).' MB';
    }

    /** Kode SubSLS dari awal nama file, contoh 9203140001000100_WSS.jpg. */
    public static function kode(string $nama): ?string
    {
        return preg_match('/^(\d{16})(?!\d)/', $nama, $m) ? $m[1] : null;
    }

    public static function pesanTanpaKode(): string
    {
        return 'Nama file harus diawali kode SubSLS 16 digit, contoh: 9203140001000100_WSS.jpg.';
    }

    public static function pesanDiabaikan(string $kode, int|string $tahun, int|string $semester): string
    {
        return "Kode {$kode} tidak ada di periode {$tahun} Semester {$semester}. Peta diabaikan dan tidak diunggah.";
    }

    /**
     * Status tiap berkas hanya dari nama dan ukurannya; isi berkas belum dikirim. Urutannya sama dengan masukan.
     *
     * @param  list<array{nama: string, ukuran: int|string}>  $berkas
     * @return list<array{nama: string, kode: ?string, status: string, catatan: ?string}>
     */
    public static function periksa(array $berkas, int $tahun, string $semester): array
    {
        $kode = array_values(array_filter(array_map(fn ($b) => self::kode($b['nama']), $berkas)));
        $dikenal = MasterSubSls::whereIn('idsubsls', $kode)
            ->whereRelation('masterFileDesa', fn ($m) => $m->where('tahun', $tahun)->where('semester', $semester))
            ->pluck('nmsls', 'idsubsls');
        $berpeta = PetaWilkerstat::whereIn('idsubsls', $kode)
            ->where('tahun', $tahun)->where('semester', $semester)
            ->pluck('idsubsls')->flip();

        $terpakai = []; // kode => nama berkas yang akan dikirim

        return array_map(function (array $b) use ($dikenal, $berpeta, $tahun, $semester, &$terpakai) {
            $kode = self::kode($b['nama']);

            [$status, $catatan] = match (true) {
                ! in_array(strtolower(pathinfo($b['nama'], PATHINFO_EXTENSION)), self::EKSTENSI, true) => ['ditolak', 'Format harus JPG, PNG, atau PDF.'],
                $b['ukuran'] > self::maksKb() * 1024 => ['ditolak', 'Ukuran melebihi '.self::maksTeks().'.'],
                $kode === null => ['ditolak', self::pesanTanpaKode()],
                ! $dikenal->has($kode) => ['diabaikan', self::pesanDiabaikan($kode, $tahun, $semester)],
                isset($terpakai[$kode]) => ['ditolak', "Kode sama dengan {$terpakai[$kode]} yang sudah ada di daftar ini."],
                $berpeta->has($kode) => ['menimpa', $dikenal[$kode]],
                default => ['baru', $dikenal[$kode]],
            };

            if (in_array($status, ['baru', 'menimpa'], true)) {
                $terpakai[$kode] = $b['nama'];
            }

            return ['nama' => $b['nama'], 'kode' => $kode, 'status' => $status, 'catatan' => $catatan];
        }, $berkas);
    }
}
