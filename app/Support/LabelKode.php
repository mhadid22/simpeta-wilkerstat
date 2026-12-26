<?php

namespace App\Support;

/**
 * Label "[kode] NAMA". Kode selalu diambil dari iddesa/idsubsls, karena kolom
 * kdkec, kddesa, dan sejenisnya tersimpan tanpa nol di depan.
 */
class LabelKode
{
    public static function kecamatan(string $kode, ?string $nama): string
    {
        return self::gabung(substr($kode, 4, 3), $nama);
    }

    public static function desa(string $kode, ?string $nama): string
    {
        return self::gabung(substr($kode, 7, 3), $nama);
    }

    public static function sls(string $kode, ?string $nama): string
    {
        return self::gabung(substr($kode, 10, 4), $nama);
    }

    public static function kodeSubSls(string $kode): string
    {
        return substr($kode, 14, 2);
    }

    private static function gabung(string $kode, ?string $nama): string
    {
        return trim("[{$kode}] {$nama}");
    }
}
