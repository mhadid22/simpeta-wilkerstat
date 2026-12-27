<?php

namespace App\Support;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\Wilayah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Bagian bersama import Master SubSLS dan Master File Desa dari Excel BPS. Dipakai halaman
 * unggah dan command import:wilkerstat, supaya aturannya tidak menyimpang.
 *
 * Urutannya: SubSLS dulu (ImportSubSls, membentuk desa), baru MFD (ImportMfd, melengkapi desa).
 * Alur tiap file: baca() -> pastikanKolom() -> susun() -> ringkas() -> terapkan().
 */
abstract class ImportMaster
{
    public const MFD = 'mfd';

    public const SUBSLS = 'msubsls';

    /** Awalan nama file, kolom kunci, dan panjang kuncinya. */
    public const JENIS = '';

    public const KUNCI = '';

    protected const DIGIT = 0;

    /** Kolom yang harus ada di file. Kolom lain di KOLOM opsional; di luar itu diabaikan. */
    public const WAJIB = [];

    /**
     * kolom => [tipe, batas]. Teks: panjang maksimum; angka: nilai maksimum.
     * Tanda ? berarti sel boleh kosong. Tipe jumlah: sel kosong dibaca 0.
     */
    protected const KOLOM = [];

    /** Kolom kode opsional => [mulai, panjang]; bila terisi harus sama dengan potongan kunci. */
    protected const POTONGAN = ['kdprov' => [0, 2], 'kdkab' => [2, 2]];

    public static function untuk(string $jenis): self
    {
        return $jenis === self::MFD ? new ImportMfd : new ImportSubSls;
    }

    /** Apakah data dari jenis file ini sudah pernah masuk untuk periode itu? */
    abstract public function periodeAda(int $tahun, string $semester): bool;

    /**
     * Selisih isi file dengan database, untuk pratinjau.
     *
     * @param array<array<string, mixed>> $baris hasil susun() untuk satu periode
     * @return array<string, mixed>
     */
    abstract public function ringkas(int $tahun, string $semester, array $baris): array;

    /**
     * Simpan satu periode dalam satu transaksi.
     *
     * @param array<array<string, mixed>> $baris hasil susun() untuk satu periode
     */
    abstract public function terapkan(int $tahun, string $semester, array $baris, bool $hapus, ?int $userId = null): void;

    /** @return array{kolom: list<string>, baris: array<int, array<string, mixed>>} baris berkunci nomor baris Excel */
    public static function baca(string $path): array
    {
        // 5.000 baris x 30 kolom memerlukan lebih dari 128 MB, batas bawaan PHP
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
     * Pemeriksaan khusus halaman unggah: nama file, kode kabupaten, dan kecocokan isi.
     *
     * @return array{int, string} tahun dan semester
     */
    public function periodeDariNama(string $namaFile): array
    {
        $kab = config('atlas.kode_kabupaten');
        $jenis = static::JENIS;

        if (! preg_match('/^(mfd|msubsls)_(\d{2})_([12])_(\d{4})\.xlsx$/Di', $namaFile, $m)) {
            BacaExcel::tolak("Nama file tidak sesuai. Gunakan pola {$jenis}_{tahun 2 digit}_{semester}_{$kab}.xlsx, contoh ".self::contohNama($jenis).'.');
        }

        if (strtolower($m[1]) !== $jenis) {
            BacaExcel::tolak('File ini untuk halaman '.($jenis === self::MFD ? 'Master SubSLS' : 'Master File Desa').", bukan halaman ini. Nama file di sini harus diawali {$jenis}_.");
        }

        if ($m[4] !== $kab) {
            BacaExcel::tolak("Kode kabupaten pada nama file ({$m[4]}) bukan {$kab}.");
        }

        return [2000 + (int) $m[2], $m[3]];
    }

    public static function contohNama(string $jenis): string
    {
        return "{$jenis}_26_1_".config('atlas.kode_kabupaten').'.xlsx';
    }

    /** @param list<string> $kolom */
    public function pastikanKolom(array $kolom): void
    {
        if ($hilang = array_diff(static::WAJIB, $kolom)) {
            BacaExcel::tolak('Kolom wajib tidak ditemukan: '.implode(', ', $hilang).'.');
        }
    }

    /** @param array<int, array<string, mixed>> $baris */
    public function pastikanSesuaiNama(array $baris, int $tahun, string $semester): void
    {
        $kab = config('atlas.kode_kabupaten');
        $kunci = static::KUNCI;

        foreach ($baris as $nomor => $b) {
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
     * @return array{periode: array<string, array<array<string, mixed>>>, ditolak: list<array{baris: int, kode: string, kelompok: string, alasan: string}>, sel_kosong: int}
     */
    public function susun(array $baris): array
    {
        $periode = [];
        $ditolak = [];
        $pertama = []; // "periode|kode" => nomor baris
        $selKosong = 0;

        foreach ($baris as $nomor => $b) {
            $per = trim((string) ($b['semester'] ?? ''));
            $kode = trim((string) ($b[static::KUNCI] ?? ''));
            $nilai = [];

            foreach (static::KOLOM as $kolom => [$tipe]) {
                $selKosong += (int) ($tipe === 'jumlah' && trim((string) ($b[$kolom] ?? '')) === '');
            }

            $salah = $this->periksaKode($per, $kode, $b);

            if (! $salah && isset($pertama["{$per}|{$kode}"])) {
                $salah = ['Kode ganda', 'Kode sama dengan baris '.$pertama["{$per}|{$kode}"]];
            } elseif (! $salah) {
                $pertama["{$per}|{$kode}"] = $nomor;

                foreach (static::KOLOM as $kolom => [$tipe, $batas]) {
                    // Kolom opsional yang tidak ada di file tidak mengosongkan nilai di database
                    if (! array_key_exists($kolom, $b)) {
                        continue;
                    }
                    [$nilai[$kolom], $salah] = self::normalkan($kolom, $b[$kolom], $tipe, $batas);
                    if ($salah) {
                        break;
                    }
                }
            }

            if ($salah) {
                $ditolak[] = ['baris' => $nomor, 'kode' => mb_substr($kode, 0, 40), 'kelompok' => $salah[0], 'alasan' => $salah[1]];
            } else {
                $periode[$per][$kode] = $nilai;
            }
        }

        return ['periode' => $periode, 'ditolak' => $ditolak, 'sel_kosong' => $selKosong];
    }

    /** @return array{int, string} "2025_2" menjadi [2025, "2"] */
    public static function pecah(string $periode): array
    {
        [$tahun, $semester] = explode('_', $periode);

        return [(int) $tahun, $semester];
    }

    /**
     * @param array<string, mixed> $b baris mentah
     * @return ?array{string, string} [kelompok, alasan] bila barisnya harus ditolak
     */
    protected function periksaKode(string $per, string $kode, array $b): ?array
    {
        if (! preg_match('/^\d{4}_[12]$/D', $per)) {
            return ['Periode tidak sah', 'Kolom semester harus berformat tahun_semester, contoh 2026_1'];
        }

        if (! preg_match('/^\d{'.static::DIGIT.'}$/D', $kode)) {
            return ['Kode tidak sah', 'Kode '.static::KUNCI.' harus '.static::DIGIT.' digit'];
        }

        foreach (static::POTONGAN as $kolom => [$mulai, $panjang]) {
            $isi = trim((string) ($b[$kolom] ?? ''));
            $seharusnya = substr($kode, $mulai, $panjang);

            // Sel berformat angka kehilangan nol di depan
            if ($isi !== '' && str_pad($isi, $panjang, '0', STR_PAD_LEFT) !== $seharusnya) {
                return ["Kolom {$kolom} tidak cocok dengan ".static::KUNCI,
                    "Kolom {$kolom} berisi ".self::kutip($isi).', padahal menurut '.static::KUNCI." seharusnya \"{$seharusnya}\""];
            }
        }

        return null;
    }

    /** @return Collection<string, object> iddesa => baris master_file_desas */
    protected static function desaLama(int $tahun, string $semester): Collection
    {
        return DB::table('master_file_desas')->where('tahun', $tahun)->where('semester', $semester)
            ->orderBy('iddesa')->get()->keyBy('iddesa');
    }

    protected static function subSlsLama(int $tahun, string $semester): \Illuminate\Database\Query\Builder
    {
        return DB::table('master_sub_sls')
            ->join('master_file_desas as mfd', 'mfd.id', '=', 'master_sub_sls.master_file_desa_id')
            ->where('mfd.tahun', $tahun)->where('mfd.semester', $semester)
            ->select('master_sub_sls.*');
    }

    /**
     * @param Collection<string, object> $lama
     * @param array<array<string, mixed>> $baris
     * @param list<string> $abaikan kolom yang tidak ikut dibandingkan
     * @return array{baru: list<string>, berubah: list<string>, hapus: Collection<string, object>}
     */
    protected static function bandingkan(Collection $lama, array $baris, array $abaikan = []): array
    {
        $baru = $berubah = [];

        foreach ($baris as $kode => $nilai) {
            if (! isset($lama[$kode])) {
                $baru[] = (string) $kode;

                continue;
            }

            foreach ($nilai as $kolom => $isi) {
                if (! in_array($kolom, $abaikan, true) && ! self::sama($isi, $lama[$kode]->$kolom)) {
                    $berubah[] = (string) $kode;
                    break;
                }
            }
        }

        return ['baru' => $baru, 'berubah' => $berubah, 'hapus' => $lama->diffKeys($baris)];
    }

    private static function sama(mixed $file, mixed $db): bool
    {
        if (is_float($file) && $db !== null) {
            return abs($file - (float) $db) < 0.0000005; // koordinat disimpan dengan 6 angka desimal
        }

        return (string) $file === (string) $db; // teks kosong dianggap sama dengan NULL
    }

    /** @return array{string|int|float|null, ?array{string, string}} nilai, lalu [kelompok, alasan] bila tidak sah */
    private static function normalkan(string $kolom, mixed $nilai, string $tipe, int $batas): array
    {
        $teks = trim((string) $nilai);
        $tolak = fn (string $alasan) => [null, ["Kolom {$kolom} tidak sah", "Kolom {$kolom} {$alasan}"]];

        if ($teks === '') {
            return match (true) {
                $tipe === 'jumlah' => [0, null],
                str_ends_with($tipe, '?') => [null, null],
                default => $tolak('kosong'),
            };
        }

        switch (rtrim($tipe, '?')) {
            case 'jenis':
                $jenis = strtoupper($teks);

                return in_array($jenis, MasterSubSls::JENIS, true) ? [$jenis, null] : [null, ['Jenis tidak dikenal',
                    'Jenis '.self::kutip($teks).' tidak dikenal. Nilai yang sah: '.implode(', ', MasterSubSls::JENIS)]];

            case 'teks':
                return mb_strlen((string) $nilai) > $batas ? $tolak("lebih dari {$batas} huruf") : [(string) $nilai, null];

            case 'jumlah':
            case 'angka':
                $angka = filter_var(is_float($nilai) && floor($nilai) === $nilai ? (int) $nilai : $teks,
                    FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $batas]]);

                return $angka === false
                    ? $tolak('berisi '.self::kutip($teks).", harus bilangan bulat 0 sampai {$batas}")
                    : [$angka, null];

            default: // desimal
                return is_numeric($nilai) && abs((float) $nilai) <= $batas
                    ? [round((float) $nilai, 6), null]
                    : $tolak('berisi '.self::kutip($teks).', bukan koordinat yang sah');
        }
    }

    private static function kutip(string $isi): string
    {
        return '"'.mb_strimwidth($isi, 0, 40, '…').'"';
    }

    /**
     * Buat atau perbarui wilayah provinsi sampai desa. Nama null berarti tidak diubah.
     *
     * @param array<array<string, mixed>> $desa iddesa => nama-namanya
     * @return Collection<string, int> kode desa => id wilayah
     */
    protected static function simpanWilayah(int $tahun, string $semester, array $desa): Collection
    {
        // File periode lama tidak boleh mengembalikan nama wilayah ke versi lama
        $terbaru = ! MasterFileDesa::where('tahun', '>', $tahun)
            ->orWhere(fn ($q) => $q->where('tahun', $tahun)->where('semester', '>', $semester))->exists();
        $idInduk = collect();

        foreach (['provinsi' => 2, 'kabupaten' => 4, 'kecamatan' => 7, 'desa' => 10] as $level => $digit) {
            $kolomNama = ['provinsi' => 'nmprov', 'kabupaten' => 'nmkab', 'kecamatan' => 'nmkec', 'desa' => 'nmdesa'][$level];
            $nama = [];
            foreach ($desa as $kode => $nilai) {
                $nama[substr((string) $kode, 0, $digit)] ??= $nilai[$kolomNama] ?? null;
            }

            $ada = Wilayah::whereIn('kode_wilayah', array_map(strval(...), array_keys($nama)))->get()->keyBy('kode_wilayah');
            $ditulis = [];

            foreach ($nama as $kode => $n) {
                $kode = (string) $kode;
                $lama = $ada[$kode] ?? null;
                $n = $lama && (! $terbaru || $n === null) ? $lama->nama_wilayah : ($n ?? strtoupper($level).' '.$kode);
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
}
