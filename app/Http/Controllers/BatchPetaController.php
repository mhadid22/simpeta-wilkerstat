<?php

namespace App\Http\Controllers;

use App\Models\PetaWilkerstat;
use App\Support\BatchPeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BatchPetaController extends Controller
{
    public function template(): StreamedResponse
    {
        return response()->streamDownload(
            fn () => (new Xlsx(BatchPeta::template()))->save('php://output'),
            'template-unduh-peta.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /** Tahap 1: cocokkan isi Excel dengan data, lalu simpan hasilnya di server. */
    public function periksa(Request $request): JsonResponse
    {
        $maksKb = config('atlas.batch.maks_excel_kb');
        $request->validate(
            ['file' => ['required', 'file', 'extensions:xlsx', "max:{$maksKb}"]],
            [
                'file.required' => 'Pilih file Excel terlebih dulu.',
                'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin terlalu besar.',
                'file.extensions' => 'File harus berformat .xlsx.',
                'file.max' => "Ukuran file Excel maksimal {$maksKb} KB.",
            ],
        );

        $hasil = BatchPeta::periksa($request->file('file')->getRealPath());
        $token = null;

        if ($hasil['peta']->isNotEmpty()) {
            $token = Str::random(40);
            Cache::put(
                $this->kunci($request, $token),
                $hasil['peta']->pluck('id')->all(),
                now()->addMinutes(config('atlas.batch.menit_berlaku')),
            );
        }

        return response()->json([
            'token' => $token,
            'ringkasan' => $hasil['ringkasan'],
            'baris' => $hasil['baris'],
            'ukuran_mb' => round($hasil['ukuran'] / 1024 / 1024, 1),
        ]);
    }

    /** Tahap 2: daftar peta diambil dari server, bukan dari browser. */
    public function unduh(Request $request): BinaryFileResponse|RedirectResponse
    {
        $token = $request->validate(['token' => ['required', 'string', 'size:40']])['token'];
        $ids = Cache::get($this->kunci($request, $token));

        if (! $ids) {
            return back()->withErrors(['token' => 'Hasil pemeriksaan sudah kedaluwarsa. Unggah ulang file Excel.']);
        }

        // Peta bisa saja dihapus atau diganti sejak pemeriksaan
        $peta = PetaWilkerstat::whereIn('id', $ids)->orderBy('idsubsls')->get();
        $lengkap = $peta->every(fn ($p) => Storage::disk(PetaWilkerstat::DISK)->exists($p->path_file));

        if (! $lengkap || $peta->count() !== count($ids)) {
            return back()->withErrors(['token' => 'Ada peta yang berubah sejak pemeriksaan. Unggah ulang file Excel.']);
        }

        BatchPeta::pastikanDalamBatas($peta);
        set_time_limit(300);

        $nama = 'peta-wilkerstat_'.now(config('atlas.zona_waktu'))->format('Ymd-His').'.zip';

        return response()->download(BatchPeta::buatZip($peta), $nama, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    /** ID pengguna ikut di kunci, sehingga token tidak berlaku untuk akun lain. */
    private function kunci(Request $request, string $token): string
    {
        return "batch-peta:{$request->user()->id}:{$token}";
    }
}
