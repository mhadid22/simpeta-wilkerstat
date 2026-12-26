<?php

namespace App\Http\Controllers;

use App\Support\BacaExcel;
use App\Support\ImportMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Unggah file MFD dan SubSLS per semester (administrator). $jenis ditentukan oleh route. */
class UnggahMasterController extends Controller
{
    /** Tahap 1: periksa file dan simpan hasilnya di server. Belum ada data yang berubah. */
    public function periksa(Request $request, string $jenis): JsonResponse
    {
        $maksKb = config('atlas.unggah_master.maks_kb');
        $request->validate(
            ['file' => ['required', 'file', 'extensions:xlsx', "max:{$maksKb}"]],
            [
                'file.required' => 'Pilih file Excel terlebih dulu.',
                'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin melebihi batas server.',
                'file.extensions' => 'File harus berformat .xlsx.',
                'file.max' => 'Ukuran file maksimal '.round($maksKb / 1024).' MB.',
            ],
        );

        $file = $request->file('file');
        [$tahun, $semester] = ImportMaster::periodeDariNama($jenis, $file->getClientOriginalName());

        if ($jenis === ImportMaster::SUBSLS && ! ImportMaster::periodeAda(ImportMaster::MFD, $tahun, $semester)) {
            BacaExcel::tolak('Unggah file MFD periode ini lebih dulu.');
        }

        $isi = ImportMaster::baca($file->getRealPath());
        ImportMaster::pastikanSesuaiNama($jenis, $isi, $tahun, $semester);

        ['periode' => $periode, 'ditolak' => $ditolak] = ImportMaster::susun($jenis, $isi['baris']);
        $baris = $periode["{$tahun}_{$semester}"] ?? [];
        $ringkasan = ImportMaster::ringkas($jenis, $tahun, $semester, $baris);
        $token = null;

        // Baris yang ditolak akan dianggap tidak ada di file dan ikut terhapus, jadi file harus bersih dulu
        if (! $ditolak) {
            $token = Str::random(40);
            Cache::put(
                $this->kunci($request, $jenis, $token),
                compact('tahun', 'semester', 'baris', 'ringkasan'),
                now()->addMinutes(config('atlas.unggah_master.menit_berlaku')),
            );
        }

        return response()->json([
            'token' => $token,
            'periode' => "{$tahun} Semester {$semester}",
            'sudah_ada' => ImportMaster::periodeAda($jenis, $tahun, $semester),
            'ringkasan' => ['total' => count($isi['baris']), 'ditolak' => count($ditolak)] + $ringkasan,
            'ditolak' => array_slice($ditolak, 0, 100),
        ]);
    }

    /** Tahap 2: data diambil dari server, bukan dari browser. */
    public function terapkan(Request $request, string $jenis): JsonResponse
    {
        $token = $request->validate(
            ['token' => ['required', 'string', 'size:40'], 'setuju' => ['accepted']],
            ['setuju.accepted' => 'Centang pernyataan bahwa isi file sudah diperiksa.'],
        )['token'];
        $kunci = $this->kunci($request, $jenis, $token);

        // Dua admin yang menerapkan bersamaan harus bergantian
        $data = Cache::lock('unggah-master', 120)->block(15, function () use ($kunci, $jenis, $request) {
            $data = Cache::get($kunci)
                ?? throw ValidationException::withMessages(['token' => 'Hasil pemeriksaan sudah kedaluwarsa. Unggah ulang file.']);
            ['tahun' => $tahun, 'semester' => $semester, 'baris' => $baris] = $data;

            if (ImportMaster::ringkas($jenis, $tahun, $semester, $baris) !== $data['ringkasan']
                || ($jenis === ImportMaster::SUBSLS && ! ImportMaster::desaLengkap($tahun, $semester, $baris))) {
                throw ValidationException::withMessages(['token' => 'Data di database berubah sejak pemeriksaan. Unggah ulang file untuk memeriksa lagi.']);
            }

            ImportMaster::terapkan($jenis, $tahun, $semester, $baris, hapus: true, userId: $request->user()->id);
            Cache::forget($kunci);

            return Arr::except($data, 'baris') + ['jumlah' => count($baris)];
        });

        ['baru' => $baru, 'berubah' => $berubah, 'hapus' => $hapus] = $data['ringkasan'];
        $satuan = $jenis === ImportMaster::MFD ? 'desa' : 'SubSLS';
        $request->session()->flash('status',
            "{$data['tahun']} Semester {$data['semester']}, {$data['jumlah']} {$satuan}: {$baru} baru, {$berubah} berubah, {$hapus} dihapus.");

        return response()->json([
            'url' => route($jenis === ImportMaster::MFD ? 'mfd.index' : 'subsls.index', Arr::only($data, ['tahun', 'semester'])),
        ]);
    }

    /** ID pengguna ikut di kunci, sehingga token tidak berlaku untuk akun lain. */
    private function kunci(Request $request, string $jenis, string $token): string
    {
        return "unggah-master:{$jenis}:{$request->user()->id}:{$token}";
    }
}
