<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriksaPetaRequest;
use App\Http\Requests\StorePetaWilkerstatRequest;
use App\Models\MasterFileDesa;
use App\Models\PetaWilkerstat;
use App\Support\FilterWilayah;
use App\Support\PetaThumbnail;
use App\Support\UnggahPeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PetaWilkerstatController extends Controller
{
    public function index(Request $request): View
    {
        $filter = new FilterWilayah($request);

        // Periode opsional, contoh ?periode=2026_1. Yang belum punya peta tetap sah dan hasilnya kosong
        $dipilih = $request->query('periode');
        $dipilih = is_string($dipilih) && preg_match('/^\d{4}_[12]$/D', $dipilih) ? $dipilih : null;
        $periodeOptions = PetaWilkerstat::select('tahun', 'semester')->distinct()->toBase()->get()
            ->map(fn ($p) => "{$p->tahun}_{$p->semester}")->push($dipilih)->filter()->unique()->sortDesc()
            ->mapWithKeys(fn ($p) => [$p => str_replace('_', ' Semester ', $p)]);

        $petaList = $filter->awalan === '' ? null : PetaWilkerstat::with('wilayah:id,nama_wilayah')
            ->tap($filter->terapkan(...))
            ->when($dipilih, fn ($q) => $q->where(array_combine(['tahun', 'semester'], explode('_', $dipilih))))
            ->orderBy('idsubsls')
            ->orderByDesc('tahun')->orderByDesc('semester')->orderByDesc('id')
            ->paginate(config('atlas.peta_per_halaman'))
            ->withQueryString();

        // Isian awal form unggah: periode yang sedang dilihat, atau periode Master terbaru
        $periode = $dipilih
            ? array_combine(['tahun', 'semester'], explode('_', $dipilih))
            : (MasterFileDesa::orderByDesc('tahun')->orderByDesc('semester')->first(['tahun', 'semester'])?->only('tahun', 'semester')
                ?? ['tahun' => now()->year, 'semester' => '1']);

        return view('peta.index', compact('filter', 'petaList', 'periode', 'periodeOptions', 'dipilih'));
    }

    /** Tahap 1 unggah: status tiap berkas dari nama dan ukurannya, sebelum isinya dikirim. */
    public function periksa(PeriksaPetaRequest $request): JsonResponse
    {
        return response()->json(['berkas' => UnggahPeta::periksa(
            $request->validated('berkas'),
            (int) $request->validated('tahun'),
            (string) $request->validated('semester'),
        )]);
    }

    /**
     * Tahap 2, dipanggil sekali per berkas. SubSLS dikenali dari nama file. Peta dengan kode dan periode yang sama digantikan,
     * sama seperti import:wilkerstat.
     */
    public function store(StorePetaWilkerstatRequest $request): RedirectResponse|JsonResponse
    {
        $file = $request->file('file_peta');
        $subSls = $request->subSls();
        $idsubsls = $subSls->idsubsls;
        ['tahun' => $tahun, 'semester' => $semester] = $request->validated();

        $disk = Storage::disk(PetaWilkerstat::DISK);
        $kunci = compact('idsubsls', 'tahun', 'semester');
        $peta = PetaWilkerstat::firstOrNew($kunci);
        $pathLama = $peta->path_file;

        $path = $file->storeAs(
            "peta-wilkerstat/{$tahun}_{$semester}",
            "{$idsubsls}_WSS.{$file->extension()}",
            PetaWilkerstat::DISK,
        );

        if ($path === false) {
            throw ValidationException::withMessages(['file_peta' => 'File peta gagal disimpan. Coba lagi.']);
        }

        $diganti = $peta->exists;
        $peta->fill([
            'wilayah_id'        => $subSls->masterFileDesa->wilayah_id,
            'master_sub_sls_id' => $subSls->id,
            'nama_file'         => $file->getClientOriginalName(),
            'path_file'         => $path,
            'jenis_file'        => $file->extension() === 'pdf' ? 'pdf' : 'jpeg',
            'uploaded_by'       => $request->user()->id,
        ]);
        $peta->updated_at = now(); // versi URL gambar, lihat PetaWilkerstat::getUrlAttribute()
        $peta->save();

        if ($pathLama) {
            $disk->delete(PetaThumbnail::path($pathLama));

            if ($pathLama !== $path) {
                $disk->delete($pathLama);
            }
        }

        PetaThumbnail::buat($path);

        $pesan = "Peta {$idsubsls} berhasil ".($diganti ? 'diperbarui.' : 'diunggah.');

        return $request->expectsJson()
            ? response()->json(['status' => $diganti ? 'diganti' : 'berhasil', 'pesan' => $pesan])
            : back()->with('status', $pesan);
    }

    public function download(PetaWilkerstat $peta): StreamedResponse
    {
        $this->pastikanFileAda($peta);

        return Storage::disk(PetaWilkerstat::DISK)->download($peta->path_file, $peta->nama_file);
    }

    /** Tampilkan file asli di browser. */
    public function lihat(PetaWilkerstat $peta): StreamedResponse
    {
        $this->pastikanFileAda($peta);

        return $this->tampilkan($peta->path_file);
    }

    public function thumbnail(PetaWilkerstat $peta): StreamedResponse
    {
        $this->pastikanFileAda($peta);

        $thumb = PetaThumbnail::path($peta->path_file);

        // Kembali ke file asli bila thumbnail belum ada
        return $this->tampilkan(Storage::disk(PetaWilkerstat::DISK)->exists($thumb) ? $thumb : $peta->path_file);
    }

    private function tampilkan(string $path): StreamedResponse
    {
        return Storage::disk(PetaWilkerstat::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=3600', // hanya cache browser pengguna, bukan proxy
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function pastikanFileAda(PetaWilkerstat $peta): void
    {
        abort_unless(Storage::disk(PetaWilkerstat::DISK)->exists($peta->path_file), 404, 'File peta tidak ditemukan.');
    }

    public function destroy(Request $request, PetaWilkerstat $peta): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        Storage::disk(PetaWilkerstat::DISK)->delete([$peta->path_file, PetaThumbnail::path($peta->path_file)]);
        $peta->delete();

        return back()->with('status', 'Peta wilkerstat berhasil dihapus.');
    }
}
