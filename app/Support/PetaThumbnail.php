<?php

namespace App\Support;

use App\Models\PetaWilkerstat;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Thumbnail JPG untuk kartu peta. File asli berukuran A3 300dpi (2-4 MB),
 * terlalu berat untuk ditampilkan di grid.
 */
class PetaThumbnail
{
    private const LEBAR_MAKS = 640;

    private const PIKSEL_MAKS = 40_000_000; // A3 300dpi sekitar 17 juta piksel

    public static function path(string $pathFile): string
    {
        // Subfolder periode dipertahankan agar nama file yang sama tidak bertabrakan
        $relatif = Str::after($pathFile, 'peta-wilkerstat/');

        return 'peta-wilkerstat/thumbs/'.preg_replace('/\.[^.\/]+$/', '', $relatif).'.jpg';
    }

    /**
     * Mengembalikan false bila thumbnail tidak bisa dibuat (PDF, file rusak, memori
     * kurang). Pemanggil tidak perlu gagal: tampilan kembali memakai file asli.
     */
    public static function buat(string $pathFile): bool
    {
        $disk = Storage::disk(PetaWilkerstat::DISK);

        if (! extension_loaded('gd') || ! $disk->exists($pathFile)) {
            return false;
        }

        $sumber = $disk->path($pathFile);
        $info = @getimagesize($sumber);

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
            || ! self::siapkanMemori($info[0], $info[1])) {
            return false;
        }

        $asli = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($sumber) : @imagecreatefromjpeg($sumber);

        if (! $asli) {
            return false;
        }

        $lebar = min(self::LEBAR_MAKS, $info[0]);
        $tinggi = max(1, (int) round($info[1] * $lebar / $info[0]));

        $thumb = imagecreatetruecolor($lebar, $tinggi);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255)); // PNG transparan
        imagecopyresampled($thumb, $asli, 0, 0, 0, 0, $lebar, $tinggi, $info[0], $info[1]);
        unset($asli);

        $rotasi = [3 => 180, 6 => -90, 8 => 90][self::orientasi($sumber, $info[2])] ?? 0;

        if ($rotasi !== 0) {
            $thumb = imagerotate($thumb, $rotasi, 0);
        }

        ob_start();
        imagejpeg($thumb, null, 78);

        return $disk->put(self::path($pathFile), ob_get_clean());
    }

    /**
     * Kehabisan memori adalah fatal error yang tidak bisa ditangkap, jadi batasnya
     * dinaikkan lebih dulu sesuai ukuran gambar. Gambar di atas PIKSEL_MAKS ditolak.
     */
    private static function siapkanMemori(int $lebar, int $tinggi): bool
    {
        if ($lebar * $tinggi > self::PIKSEL_MAKS) {
            return false;
        }

        $batas = ini_parse_quantity(ini_get('memory_limit'));
        $perlu = memory_get_usage(true) + $lebar * $tinggi * 6 + 32 * 1024 * 1024;

        return $batas <= 0 || $perlu <= $batas || @ini_set('memory_limit', (string) $perlu) !== false;
    }

    private static function orientasi(string $sumber, int $tipe): int
    {
        if ($tipe !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return 1;
        }

        return (int) ((@exif_read_data($sumber) ?: [])['Orientation'] ?? 1);
    }
}
