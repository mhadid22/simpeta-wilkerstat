<?php

namespace App\Support;

use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as PembacaXlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Unduh banyak peta sekaligus berdasarkan daftar kode SubSLS dari file Excel. */
class BatchPeta
{
    private const LEMBAR = 'Daftar Peta';

    private const KOLOM = 'idsubsls';

    /** Isi .xlsx terkompresi; batas ini mencegah file kecil mengembang sampai memori habis. */
    private const MAKS_BYTE_TEREKSTRAK = 5 * 1024 * 1024;

    public static function template(): Spreadsheet
    {
        $maksBaris = config('atlas.batch.maks_baris');
        $buku = new Spreadsheet;

        $daftar = $buku->getActiveSheet()->setTitle(self::LEMBAR);
        $daftar->setCellValue('A1', self::KOLOM);
        $daftar->getStyle('A1')->getFont()->setBold(true);
        $daftar->getStyle('A1:A'.($maksBaris + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $daftar->getColumnDimension('A')->setWidth(24);
        $daftar->freezePane('A2');

        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $petunjuk->getColumnDimension('A')->setWidth(100);
        foreach ([
            'Petunjuk pengisian',
            '1. Isi lembar "'.self::LEMBAR.'" mulai baris 2, satu kode SubSLS per baris.',
            '2. Kode terdiri dari 16 digit, contoh: 9203140001000100 (sama dengan angka di awal nama file peta).',
            '3. Jangan mengubah judul kolom "'.self::KOLOM.'" dan format Text pada kolom A.',
            '4. Saat menempel dari file lain, pilih Paste Values. Excel hanya menyimpan 15 digit angka, jadi kode berformat Number ditolak karena digit terakhirnya bisa berubah.',
            "5. Maksimal {$maksBaris} baris, dan ".config('atlas.batch.maks_peta').' peta atau '.config('atlas.batch.maks_mb').' MB per unduhan.',
        ] as $i => $teks) {
            $petunjuk->setCellValueExplicit('A'.($i + 1), $teks, DataType::TYPE_STRING);
        }
        $petunjuk->getStyle('A1')->getFont()->setBold(true);
        $petunjuk->getStyle('A1:A6')->getAlignment()->setWrapText(true);

        return $buku;
    }

    /**
     * @return array{ringkasan: array<string, int>, baris: list<array<string, mixed>>, peta: Collection<int, PetaWilkerstat>, ukuran: int}
     */
    public static function periksa(string $pathExcel): array
    {
        $isian = self::bacaKode($pathExcel);
        $kodeUnik = collect($isian)->pluck('kode')->unique()->values();

        $nama = MasterSubSls::whereIn('idsubsls', $kodeUnik)->pluck('nmsls', 'idsubsls');
        $tersedia = PetaWilkerstat::whereIn('idsubsls', $kodeUnik)
            ->orderByDesc('tahun')->orderByDesc('semester')->orderByDesc('id')
            ->get()
            ->unique('idsubsls') // periode terbaru
            ->filter(fn ($p) => Storage::disk(PetaWilkerstat::DISK)->exists($p->path_file))
            ->keyBy('idsubsls');

        $ringkasan = ['total' => count($isian), 'siap' => 0, 'belum' => 0, 'invalid' => 0, 'duplikat' => 0];
        $terpakai = [];
        $baris = [];

        foreach ($isian as ['baris' => $nomor, 'kode' => $kode, 'angka' => $angka]) {
            $catatan = null;

            if ($angka) {
                $status = 'invalid';
                $catatan = 'Sel berformat Number, ubah menjadi Text lalu isi ulang';
            } elseif (! preg_match('/^\d{16}$/D', $kode)) {
                $status = 'invalid';
                $catatan = 'Harus 16 digit angka';
            } elseif (isset($terpakai[$kode])) {
                $status = 'duplikat';
                $catatan = "Sama dengan baris {$terpakai[$kode]}";
            } elseif (! isset($nama[$kode])) {
                $status = 'invalid';
                $catatan = 'Tidak ada di Master SubSLS';
            } else {
                $status = isset($tersedia[$kode]) ? 'siap' : 'belum';
            }

            if (! $angka) {
                $terpakai[$kode] ??= $nomor;
            }

            $ringkasan[$status]++;
            $baris[] = [
                'baris' => $nomor,
                'kode' => mb_substr($kode, 0, 40),
                'nama' => $angka ? null : ($nama[$kode] ?? null),
                'status' => $status,
                'catatan' => $catatan,
            ];
        }

        // Baris berformat angka tidak ikut, walau nilainya kebetulan cocok
        $peta = $tersedia->filter(fn ($p) => isset($terpakai[$p->idsubsls]))->values();

        return [
            'ringkasan' => $ringkasan,
            'baris' => $baris,
            'peta' => $peta,
            'ukuran' => self::pastikanDalamBatas($peta),
        ];
    }

    /**
     * Mengembalikan total ukuran file dalam byte.
     *
     * @param Collection<int, PetaWilkerstat> $peta
     */
    public static function pastikanDalamBatas(Collection $peta): int
    {
        ['maks_peta' => $maksPeta, 'maks_mb' => $maksMb] = config('atlas.batch');

        if ($peta->count() > $maksPeta) {
            self::tolak("Ada {$peta->count()} peta yang siap diunduh, melebihi batas {$maksPeta} peta per unduhan. Bagi daftar menjadi beberapa file.");
        }

        $ukuran = $peta->sum(fn ($p) => Storage::disk(PetaWilkerstat::DISK)->size($p->path_file));

        if ($ukuran > $maksMb * 1024 * 1024) {
            self::tolak('Total ukuran peta '.ceil($ukuran / 1024 / 1024)." MB, melebihi batas {$maksMb} MB per unduhan. Bagi daftar menjadi beberapa file.");
        }

        return $ukuran;
    }

    /**
     * Membuat ZIP di folder sementara; pemanggil yang menghapusnya.
     *
     * @param Collection<int, PetaWilkerstat> $peta
     */
    public static function buatZip(Collection $peta): string
    {
        $path = tempnam(sys_get_temp_dir(), 'atlas-zip-');
        // Tetap terhapus walau pengguna membatalkan unduhan di tengah jalan
        register_shutdown_function(static fn () => @unlink($path));

        $zip = new ZipArchive;
        $berhasil = $zip->open($path, ZipArchive::OVERWRITE) === true;

        foreach ($peta as $p) {
            $nama = "{$p->idsubsls}_WSS.".strtolower(pathinfo($p->path_file, PATHINFO_EXTENSION));
            $berhasil = $berhasil
                && $zip->addFile(Storage::disk(PetaWilkerstat::DISK)->path($p->path_file), $nama)
                && $zip->setCompressionName($nama, ZipArchive::CM_STORE); // JPG sudah terkompresi
        }

        if (! $berhasil || ! $zip->close()) {
            throw new RuntimeException('File ZIP peta gagal dibuat.');
        }

        return $path;
    }

    /** @return list<array{baris: int, kode: string, angka: bool}> baris kosong dilewati */
    private static function bacaKode(string $path): array
    {
        self::pastikanXlsxWajar($path);

        try {
            $pembaca = new PembacaXlsx;
            $lembar = $pembaca->listWorksheetNames($path);
            $pembaca->setReadDataOnly(true);
            $pembaca->setLoadSheetsOnly(in_array(self::LEMBAR, $lembar, true) ? self::LEMBAR : $lembar[0]);
            $sheet = $pembaca->load($path)->getActiveSheet();
        } catch (Throwable) {
            self::tolak('File tidak bisa dibaca. Pastikan file adalah Excel .xlsx yang tidak rusak atau terkunci kata sandi.');
        }

        $kolom = null;
        foreach ($sheet->getRowIterator(1, 1)->current()->getCellIterator() as $sel) {
            if (strtolower(trim((string) $sel->getValue())) === self::KOLOM) {
                $kolom = $sel->getColumn();
                break;
            }
        }

        if (! $kolom) {
            self::tolak('Kolom "'.self::KOLOM.'" tidak ditemukan di baris pertama. Gunakan template yang disediakan.');
        }

        $isian = [];
        $maksBaris = config('atlas.batch.maks_baris');

        for ($i = 2, $akhir = $sheet->getHighestDataRow($kolom); $i <= $akhir; $i++) {
            $sel = $sheet->getCell($kolom.$i);
            $nilai = $sel->isFormula() ? $sel->getOldCalculatedValue() : $sel->getValue();
            $kode = trim((string) $nilai);

            if ($kode === '') {
                continue;
            }

            if (count($isian) >= $maksBaris) {
                self::tolak("Daftar melebihi {$maksBaris} baris. Bagi menjadi beberapa file.");
            }

            $isian[] = ['baris' => $i, 'kode' => $kode, 'angka' => is_int($nilai) || is_float($nilai)];
        }

        if (! $isian) {
            self::tolak('Belum ada kode peta yang diisi di kolom "'.self::KOLOM.'".');
        }

        return $isian;
    }

    private static function pastikanXlsxWajar(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            self::tolak('File tidak bisa dibaca. Pastikan file adalah Excel .xlsx yang tidak rusak atau terkunci kata sandi.');
        }

        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += $zip->statIndex($i)['size'];
        }
        $zip->close();

        if ($total > self::MAKS_BYTE_TEREKSTRAK) {
            self::tolak('Isi file Excel terlalu besar. Gunakan template dan isi kolom kode saja.');
        }
    }

    private static function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }
}
