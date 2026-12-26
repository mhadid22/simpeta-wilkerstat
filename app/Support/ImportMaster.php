<?php

namespace App\Support;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\SatuanKerja;
use App\Models\Wilayah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Import Master File Desa dan Master SubSLS dari Excel BPS. Dipakai halaman unggah
 * dan command import:wilkerstat, supaya aturannya tidak menyimpang.
 *
 * Alur: baca() -> [pastikanSesuaiNama()] -> susun() -> ringkas() -> terapkan().
 * File adalah sumber kebenaran untuk periodenya; periode lain tidak disentuh.
 */
class ImportMaster
{
    public const MFD = 'mfd';

    public const SUBSLS = 'msubsls';

    private const WAJIB = [
        self::MFD => ['semester', 'iddesa', 'kdkab', 'nmkab', 'kdkec', 'nmkec', 'kddesa', 'nmdesa',
            'jml_sls', 'jml_nonsls', 'jml_subsls'],
        self::SUBSLS => ['semester', 'idsubsls', 'nmsls', 'jenis', 'kdsls', 'kdsubsls', 'jumlah_kk', 'jumlah_bstt',
            'jumlah_bsbtt', 'jumlah_bsttk', 'jumlah_bku', 'jumlah_usaha', 'jumlah_muatan'],
    ];

    /** kolom => [tipe, batas]. Teks: panjang maksimum; angka: nilai maksimum. Tanda ? berarti boleh kosong. */
    private const KOLOM = [
        self::MFD => [
            'nmkab' => ['teks', 255], 'nmkec' => ['teks', 255], 'nmdesa' => ['teks', 255],
            'klas' => ['angka?', 255], 'status_desa' => ['teks?', 30], 'status_pem' => ['teks?', 30],
            'latitude' => ['desimal?', 90], 'longitude' => ['desimal?', 180],
            'jml_subsls' => ['angka', 1_000_000], 'jml_sls' => ['angka', 1_000_000],
            'jml_nonsls' => ['angka', 1_000_000], 'jml_bs' => ['angka?', 1_000_000],
        ],
        self::SUBSLS => [
            'nmsls' => ['teks', 255], 'nama_ketua' => ['teks?', 255], 'jenis' => ['teks?', 20],
            'kdsls' => ['teks?', 10], 'kdsubsls' => ['teks?', 10], 'klas' => ['angka?', 255],
            'jumlah_kk' => ['angka', MasterSubSls::MAKS_JUMLAH], 'jumlah_bstt' => ['angka', MasterSubSls::MAKS_JUMLAH],
            'jumlah_bsbtt' => ['angka', MasterSubSls::MAKS_JUMLAH], 'jumlah_bsttk' => ['angka', MasterSubSls::MAKS_JUMLAH],
            'jumlah_bku' => ['angka', MasterSubSls::MAKS_JUMLAH], 'jumlah_usaha' => ['angka', MasterSubSls::MAKS_JUMLAH],
            'jumlah_muatan' => ['angka', MasterSubSls::MAKS_JUMLAH], 'dominan' => ['angka?', 255],
        ],
    ];

    /** @return array{kolom: list<string>, baris: array<int, array<string, mixed>>} baris berkunci nomor baris Excel */
    public static function baca(string $path): array
    {
        // 5.000 baris x 25 kolom memerlukan lebih dari 128 MB, batas bawaan PHP
        if (($batas = ini_parse_quantity(ini_get('memory_limit'))) > 0 && $batas < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }

        $maksBaris = config('atlas.unggah_master.maks_baris');
        $sheet = BacaExcel::muat($path, config('atlas.unggah_master.maks_mb_terekstrak'));

        $judul = [];
        foreach ($sheet->getRowIterator(1, 1)->current()->getCellIterator() as $huruf => $sel) {
            $nama = strtolower(trim((string) BacaExcel::nilai($sel)));
            if ($nama !== '' && ! in_array($nama, $judul, true)) {
                $judul[$huruf] = $nama;
            }
        }

        $baris = [];
        for ($i = 2, $akhir = $sheet->getHighestDataRow(); $i <= $akhir; $i++) {
            $isi = [];
            foreach ($judul as $huruf => $nama) {
                $isi[$nama] = BacaExcel::nilai($sheet->getCell($huruf.$i));
            }

            if (array_filter($isi, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }

            if (count($baris) >= $maksBaris) {
                BacaExcel::tolak("Isi file melebihi {$maksBaris} baris.");
            }

            $baris[$i] = $isi;
        }

        // Lepas referensi melingkar PhpSpreadsheet supaya memorinya bisa dibebaskan
        $sheet->getParent()->disconnectWorksheets();

        if (! $baris) {
            BacaExcel::tolak('File tidak berisi data.');
        }

        return ['kolom' => array_values($judul), 'baris' => $baris];
    }

    /**
     * Pemeriksaan khusus halaman unggah: nama file, kode kabupaten, kolom wajib, dan kecocokan isi.
     *
     * @return array{int, string} tahun dan semester
     */
    public static function periodeDariNama(string $jenis, string $namaFile): array
    {
        $kab = config('atlas.kode_kabupaten');

        if (! preg_match('/^(mfd|msubsls)_(\d{2})_([12])_(\d{4})\.xlsx$/Di', $namaFile, $m)) {
            BacaExcel::tolak("Nama file tidak sesuai. Gunakan pola {$jenis}_{tahun 2 digit}_{semester}_{$kab}.xlsx, contoh {$jenis}_26_1_{$kab}.xlsx.");
        }

        if (strtolower($m[1]) !== $jenis) {
            BacaExcel::tolak('File ini untuk halaman '.($jenis === self::MFD ? 'Master SubSLS' : 'Master File Desa').", bukan halaman ini. Nama file di sini harus diawali {$jenis}_.");
        }

        if ($m[4] !== $kab) {
            BacaExcel::tolak("Kode kabupaten pada nama file ({$m[4]}) bukan {$kab}.");
        }

        return [2000 + (int) $m[2], $m[3]];
    }

    /** @param array{kolom: list<string>, baris: array<int, array<string, mixed>>} $isi */
    public static function pastikanSesuaiNama(string $jenis, array $isi, int $tahun, string $semester): void
    {
        if ($hilang = array_diff(self::WAJIB[$jenis], $isi['kolom'])) {
            BacaExcel::tolak('Kolom wajib tidak ditemukan: '.implode(', ', $hilang).'.');
        }

        $kab = config('atlas.kode_kabupaten');
        $kunci = self::kunci($jenis);

        foreach ($isi['baris'] as $nomor => $b) {
            if (trim((string) $b['semester']) !== "{$tahun}_{$semester}") {
                BacaExcel::tolak("Isi file tidak cocok dengan nama file: kolom semester di baris {$nomor} berisi \"{$b['semester']}\", seharusnya \"{$tahun}_{$semester}\".");
            }

            if (! str_starts_with(trim((string) $b[$kunci]), $kab) && ! is_float($b[$kunci])) {
                BacaExcel::tolak("Isi file tidak cocok dengan nama file: {$kunci} di baris {$nomor} tidak berawalan {$kab}.");
            }
        }
    }

    /**
     * Ubah baris mentah menjadi nilai siap simpan, dikelompokkan per periode.
     *
     * @param array<int, array<string, mixed>> $baris
     * @return array{periode: array<string, array<array<string, mixed>>>, ditolak: list<array{baris: int, kode: string, alasan: string}>}
     */
    public static function susun(string $jenis, array $baris): array
    {
        $kunci = self::kunci($jenis);
        $periode = [];
        $ditolak = [];
        $pertama = []; // "periode|kode" => nomor baris
        $desaPerPeriode = [];

        foreach ($baris as $nomor => $b) {
            $kode = $b[$kunci] ?? null;
            $alasan = null;
            $nilai = [];
            $per = trim((string) ($b['semester'] ?? ''));

            if (! preg_match('/^\d{4}_[12]$/D', $per)) {
                $alasan = 'Kolom semester harus berformat tahun_semester, contoh 2026_1';
            } elseif ($jenis === self::SUBSLS && $kode !== null && ! is_string($kode)) {
                // Excel hanya menyimpan 15 digit angka, jadi digit ke-16 tidak bisa dipercaya
                $alasan = 'Sel idsubsls berformat Number, harus Text';
            } elseif (! preg_match($jenis === self::MFD ? '/^\d{10}$/D' : '/^\d{16}$/D', $kode = trim((string) $kode))) {
                $alasan = "Kode {$kunci} harus ".($jenis === self::MFD ? 10 : 16).' digit';
            } elseif (isset($pertama["{$per}|{$kode}"])) {
                $alasan = 'Kode sama dengan baris '.$pertama["{$per}|{$kode}"];
            } else {
                $pertama["{$per}|{$kode}"] = $nomor;

                foreach (self::KOLOM[$jenis] as $kolom => [$tipe, $batas]) {
                    $nilai[$kolom] = self::normalkan($b[$kolom] ?? null, $tipe, $batas, $salah);
                    if ($salah) {
                        $alasan = "Kolom {$kolom} {$salah}";
                        break;
                    }
                }

                if (! $alasan && $jenis === self::SUBSLS) {
                    $desaPerPeriode[$per] ??= self::idDesa(...self::pecah($per));
                    if (! isset($desaPerPeriode[$per][substr($kode, 0, 10)])) {
                        $alasan = 'Desa '.substr($kode, 0, 10).' tidak ada di Master File Desa periode ini';
                    }
                }
            }

            if ($alasan) {
                $ditolak[] = ['baris' => $nomor, 'kode' => mb_substr((string) $kode, 0, 40), 'alasan' => $alasan];

                continue;
            }

            if ($jenis === self::MFD) {
                $nilai['nmprov'] = trim((string) ($b['nmprov'] ?? '')) ?: null;
            }
            $periode[$per][$kode] = $nilai;
        }

        return compact('periode', 'ditolak');
    }

    public static function periodeAda(string $jenis, int $tahun, string $semester): bool
    {
        return self::dataLama($jenis, $tahun, $semester)->exists();
    }

    /**
     * Selisih isi file dengan database, untuk pratinjau.
     *
     * @param array<array<string, mixed>> $baris hasil susun() untuk satu periode
     * @return array{baru: int, berubah: int, tetap: int, hapus: int, subsls_terhapus: int, peta_terkait: int, daftar_hapus: list<array{kode: string, nama: string}>}
     */
    public static function ringkas(string $jenis, int $tahun, string $semester, array $baris): array
    {
        $beda = self::bandingkan($jenis, $tahun, $semester, $baris);
        $idHapus = $beda['hapus']->pluck('id');
        $subSls = MasterSubSls::whereIn($jenis === self::MFD ? 'master_file_desa_id' : 'id', $idHapus);

        return [
            'baru' => count($beda['baru']),
            'berubah' => count($beda['berubah']),
            'tetap' => count($baris) - count($beda['baru']) - count($beda['berubah']),
            'hapus' => $idHapus->count(),
            'subsls_terhapus' => $jenis === self::MFD ? $subSls->clone()->count() : 0,
            'peta_terkait' => $idHapus->isEmpty() ? 0 : DB::table('peta_wilkerstats')
                ->where('tahun', $tahun)->where('semester', $semester)
                ->whereIn('idsubsls', $subSls->select('idsubsls')->toBase())->count(),
            'daftar_hapus' => $beda['hapus']->take(100)->map(fn ($r) => [
                'kode' => $r->{self::kunci($jenis)},
                'nama' => $jenis === self::MFD ? $r->nmdesa : $r->nmsls,
            ])->values()->all(),
        ];
    }

    /**
     * Simpan satu periode. Baris yang tidak ada di file hanya dihapus bila $hapus true;
     * peta dan berkasnya tidak pernah ikut terhapus.
     *
     * @param array<array<string, mixed>> $baris hasil susun() untuk satu periode
     */
    public static function terapkan(string $jenis, int $tahun, string $semester, array $baris, bool $hapus, ?int $userId = null): void
    {
        DB::transaction(function () use ($jenis, $tahun, $semester, $baris, $hapus, $userId) {
            $beda = self::bandingkan($jenis, $tahun, $semester, $baris);
            $ditulis = array_intersect_key($baris, array_flip([...$beda['baru'], ...$beda['berubah']]));

            if ($jenis === self::MFD) {
                self::simpanDesa($tahun, $semester, $baris, $ditulis, $userId);
            } else {
                self::simpanSubSls($tahun, $semester, $ditulis);
            }

            if ($hapus) {
                $model = $jenis === self::MFD ? MasterFileDesa::class : MasterSubSls::class;
                $beda['hapus']->pluck('id')->chunk(500)->each(fn ($id) => $model::whereIn('id', $id)->delete());
            }
        });
    }

    /** Semua SubSLS masih punya desa induk? Bisa berubah bila MFD diunggah di antara dua tahap. */
    public static function desaLengkap(int $tahun, string $semester, array $baris): bool
    {
        $desa = self::idDesa($tahun, $semester);

        return collect($baris)->keys()->every(fn ($kode) => isset($desa[substr((string) $kode, 0, 10)]));
    }

    /** @return array{int, string} "2025_2" menjadi [2025, "2"] */
    public static function pecah(string $periode): array
    {
        [$tahun, $semester] = explode('_', $periode);

        return [(int) $tahun, $semester];
    }

    private static function kunci(string $jenis): string
    {
        return $jenis === self::MFD ? 'iddesa' : 'idsubsls';
    }

    /** @return Collection<string, int> iddesa => id */
    private static function idDesa(int $tahun, string $semester): Collection
    {
        return MasterFileDesa::where('tahun', $tahun)->where('semester', $semester)->pluck('id', 'iddesa');
    }

    private static function dataLama(string $jenis, int $tahun, string $semester): \Illuminate\Database\Query\Builder
    {
        if ($jenis === self::MFD) {
            return DB::table('master_file_desas')->where('tahun', $tahun)->where('semester', $semester);
        }

        return DB::table('master_sub_sls')
            ->join('master_file_desas as mfd', 'mfd.id', '=', 'master_sub_sls.master_file_desa_id')
            ->where('mfd.tahun', $tahun)->where('mfd.semester', $semester)
            ->select('master_sub_sls.*');
    }

    /** @return array{baru: list<int|string>, berubah: list<int|string>, hapus: Collection<int|string, object>} */
    private static function bandingkan(string $jenis, int $tahun, string $semester, array $baris): array
    {
        $lama = self::dataLama($jenis, $tahun, $semester)->orderBy(self::kunci($jenis))->get()->keyBy(self::kunci($jenis));
        $baru = $berubah = [];

        foreach ($baris as $kode => $nilai) {
            if (! isset($lama[$kode])) {
                $baru[] = $kode;

                continue;
            }

            foreach (self::KOLOM[$jenis] as $kolom => [$tipe]) {
                if (! self::sama($nilai[$kolom], $lama[$kode]->$kolom, $tipe)) {
                    $berubah[] = $kode;
                    break;
                }
            }
        }

        return ['baru' => $baru, 'berubah' => $berubah, 'hapus' => $lama->diffKeys($baris)];
    }

    private static function sama(mixed $file, mixed $db, string $tipe): bool
    {
        if (str_starts_with($tipe, 'desimal') && $file !== null && $db !== null) {
            return abs((float) $file - (float) $db) < 0.0000005; // kolom menyimpan 6 angka desimal
        }

        return (string) $file === (string) $db; // teks kosong dianggap sama dengan NULL
    }

    /** $salah berisi alasan bila nilai tidak sah, atau null. */
    private static function normalkan(mixed $nilai, string $tipe, int $batas, ?string &$salah): string|int|float|null
    {
        $salah = null;
        $boleh = str_ends_with($tipe, '?');
        $kosong = trim((string) $nilai) === '';

        switch (rtrim($tipe, '?')) {
            case 'teks':
                if ($kosong && ! $boleh) {
                    $salah = 'kosong';
                } elseif (mb_strlen((string) $nilai) > $batas) {
                    $salah = "lebih dari {$batas} huruf";
                }

                return $kosong ? null : (string) $nilai;

            case 'angka':
                if ($kosong) {
                    return $boleh ? null : 0;
                }
                $angka = filter_var(is_float($nilai) && floor($nilai) === $nilai ? (int) $nilai : trim((string) $nilai),
                    FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $batas]]);
                $salah = $angka === false ? "harus bilangan bulat 0 sampai {$batas}" : null;

                return $angka === false ? null : $angka;

            default: // desimal
                if ($kosong) {
                    return null;
                }
                $sah = is_numeric($nilai) && abs((float) $nilai) <= $batas;
                $salah = $sah ? null : 'bukan angka koordinat yang sah';

                return $sah ? round((float) $nilai, 6) : null;
        }
    }

    private static function simpanDesa(int $tahun, string $semester, array $semua, array $ditulis, ?int $userId): void
    {
        SatuanKerja::firstOrCreate(
            ['kode_satker' => config('atlas.kode_kabupaten')],
            ['nama_satker' => 'BPS Kabupaten Sorong Selatan'],
        );

        $idWilayah = self::simpanWilayah($tahun, $semester, $semua);
        $data = [];

        foreach ($ditulis as $kode => $nilai) {
            $kode = (string) $kode;
            unset($nilai['nmprov']);
            $data[] = [
                'iddesa' => $kode, 'tahun' => $tahun, 'semester' => $semester,
                'wilayah_id' => $idWilayah[$kode],
                'kdkab' => (int) substr($kode, 2, 2), 'kdkec' => (int) substr($kode, 4, 3), 'kddesa' => (int) substr($kode, 7, 3),
                'updated_by' => $userId,
            ] + $nilai;
        }

        foreach (array_chunk($data, 500) as $potong) {
            MasterFileDesa::upsert($potong, ['iddesa', 'tahun', 'semester']);
        }
    }

    /** @return Collection<string, int> kode desa => id wilayah */
    private static function simpanWilayah(int $tahun, string $semester, array $baris): Collection
    {
        // File periode lama tidak boleh mengembalikan nama wilayah ke versi lama
        $terbaru = ! MasterFileDesa::where('tahun', '>', $tahun)
            ->orWhere(fn ($q) => $q->where('tahun', $tahun)->where('semester', '>', $semester))->exists();
        $idInduk = collect();

        foreach (['provinsi' => 2, 'kabupaten' => 4, 'kecamatan' => 7, 'desa' => 10] as $level => $digit) {
            $kolomNama = ['provinsi' => 'nmprov', 'kabupaten' => 'nmkab', 'kecamatan' => 'nmkec', 'desa' => 'nmdesa'][$level];
            $nama = [];
            foreach ($baris as $kode => $nilai) {
                $nama[substr((string) $kode, 0, $digit)] ??= $nilai[$kolomNama];
            }

            $ada = Wilayah::whereIn('kode_wilayah', array_map(strval(...), array_keys($nama)))->get()->keyBy('kode_wilayah');
            $ditulis = [];

            foreach ($nama as $kode => $n) {
                $kode = (string) $kode;
                $lama = $ada[$kode] ?? null;
                $n = $lama && (! $terbaru || $n === null) ? $lama->nama_wilayah : ($n ?? 'PROVINSI '.$kode);
                $induk = $idInduk[substr($kode, 0, [4 => 2, 7 => 4, 10 => 7][$digit] ?? 0)] ?? null;

                if (! $lama || $lama->nama_wilayah !== $n || $lama->parent_id !== $induk) {
                    $ditulis[] = ['kode_wilayah' => $kode, 'nama_wilayah' => $n, 'level' => $level, 'parent_id' => $induk];
                }
            }

            foreach (array_chunk($ditulis, 500) as $potong) {
                Wilayah::upsert($potong, ['kode_wilayah'], ['nama_wilayah', 'parent_id']);
            }

            $idInduk = Wilayah::where('level', $level)->pluck('id', 'kode_wilayah');
        }

        return $idInduk;
    }

    private static function simpanSubSls(int $tahun, string $semester, array $ditulis): void
    {
        $idDesa = self::idDesa($tahun, $semester);
        $data = [];

        foreach ($ditulis as $kode => $nilai) {
            $data[] = ['idsubsls' => (string) $kode, 'master_file_desa_id' => $idDesa[substr((string) $kode, 0, 10)]] + $nilai;
        }

        foreach (array_chunk($data, 500) as $potong) {
            MasterSubSls::upsert($potong, ['idsubsls', 'master_file_desa_id']);
        }

        // Peta yang tautannya lepas karena SubSLS-nya pernah dihapus ditautkan lagi
        DB::table('peta_wilkerstats as p')
            ->join('master_sub_sls as s', 's.idsubsls', '=', 'p.idsubsls')
            ->join('master_file_desas as m', 'm.id', '=', 's.master_file_desa_id')
            ->where('m.tahun', $tahun)->where('m.semester', $semester)
            ->where('p.tahun', $tahun)->where('p.semester', $semester)
            ->whereNull('p.master_sub_sls_id')
            ->update(['p.master_sub_sls_id' => DB::raw('s.id')]);
    }
}
