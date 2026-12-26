<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

/** Membaca .xlsx dari pengguna. Semua kegagalan menjadi pesan validasi, bukan error 500. */
class BacaExcel
{
    /**
     * @param int $maksMbTerekstrak isi .xlsx terkompresi; batas ini mencegah file kecil mengembang sampai memori habis
     * @param ?string $lembar nama lembar yang diutamakan; bila tidak ada, lembar pertama yang dibaca
     */
    public static function muat(string $path, int $maksMbTerekstrak, ?string $lembar = null): Worksheet
    {
        self::pastikanWajar($path, $maksMbTerekstrak);

        try {
            $pembaca = new Xlsx;
            $semua = $pembaca->listWorksheetNames($path);
            $pembaca->setReadDataOnly(true);
            $pembaca->setLoadSheetsOnly(in_array($lembar, $semua, true) ? $lembar : $semua[0]);

            return $pembaca->load($path)->getActiveSheet();
        } catch (Throwable) {
            self::tidakTerbaca();
        }
    }

    /** Nilai mentah: angka tetap angka. Rumus tidak dihitung, cukup hasil terakhir yang disimpan Excel. */
    public static function nilai(Cell $sel): mixed
    {
        $nilai = $sel->isFormula() ? $sel->getOldCalculatedValue() : $sel->getValue();

        return $nilai instanceof RichText ? $nilai->getPlainText() : $nilai;
    }

    public static function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }

    private static function tidakTerbaca(): never
    {
        self::tolak('File tidak dapat dibaca. Pastikan file adalah Excel .xlsx yang tidak rusak atau terkunci kata sandi.');
    }

    private static function pastikanWajar(string $path, int $maksMb): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            self::tidakTerbaca();
        }

        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += $zip->statIndex($i)['size'];
        }
        $zip->close();

        if ($total > $maksMb * 1024 * 1024) {
            self::tolak('Isi file Excel terlalu besar.');
        }
    }
}
