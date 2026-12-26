<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePetaWilkerstatRequest;
use App\Models\PetaWilkerstat;
use App\Models\SampelKegiatan;
use App\Models\Wilayah;
use App\Support\PetaThumbnail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PetaWilkerstatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Operator hanya boleh memilih wilayah yang menjadi sampel kegiatannya
        if ($user->isOperator()) {
            $wilayahOptions = Wilayah::whereIn('id', function ($q) use ($user) {
                $q->select('wilayah_id')
                    ->from('sampel_kegiatans')
                    ->where('user_id', $user->id);
            })->orderBy('nama_wilayah')->get(['id', 'nama_wilayah']);
        } else {
            $wilayahOptions = Wilayah::where('level', 'desa')
                ->orderBy('nama_wilayah')->get(['id', 'nama_wilayah']);
        }

        $wilayahId = $request->integer('wilayah_id') ?: $wilayahOptions->first()?->id;

        $petaQuery = PetaWilkerstat::with('wilayah:id,nama_wilayah')
            ->when($wilayahId, fn ($q) => $q->where('wilayah_id', $wilayahId));

        // Operator hanya melihat peta pada wilayah sampelnya
        if ($user->isOperator()) {
            $petaQuery->whereIn('wilayah_id', $wilayahOptions->pluck('id'));
        }

        $petaList = $petaQuery->latest()->get();

        return view('peta.index', compact('wilayahOptions', 'wilayahId', 'petaList'));
    }

    public function store(StorePetaWilkerstatRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $path = $request->file('file_peta')->store('peta-wilkerstat', PetaWilkerstat::DISK);
        PetaThumbnail::buat($path);

        PetaWilkerstat::create([
            'wilayah_id'    => $data['wilayah_id'],
            'nama_kegiatan' => $data['nama_kegiatan'] ?? null,
            'nama_file'     => $request->file('file_peta')->getClientOriginalName(),
            'path_file'     => $path,
            'jenis_file'    => strtolower($request->file('file_peta')->extension()) === 'pdf' ? 'pdf' : 'jpeg',
            'tahun'         => $data['tahun'],
            'semester'      => $data['semester'],
            'uploaded_by'   => $request->user()->id,
        ]);

        return back()->with('status', 'Peta wilkerstat berhasil diunggah.');
    }

    public function download(Request $request, PetaWilkerstat $peta): StreamedResponse
    {
        $this->pastikanBolehAkses($request, $peta);

        return Storage::disk(PetaWilkerstat::DISK)->download($peta->path_file, $peta->nama_file);
    }

    /** Tampilkan file asli di browser. */
    public function lihat(Request $request, PetaWilkerstat $peta): StreamedResponse
    {
        $this->pastikanBolehAkses($request, $peta);

        return $this->tampilkan($peta->path_file);
    }

    public function thumbnail(Request $request, PetaWilkerstat $peta): StreamedResponse
    {
        $this->pastikanBolehAkses($request, $peta);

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

    private function pastikanBolehAkses(Request $request, PetaWilkerstat $peta): void
    {
        $user = $request->user();

        // Operator hanya boleh membuka peta dari wilayah yang menjadi sampelnya
        if ($user->isOperator()) {
            $diizinkan = SampelKegiatan::where('user_id', $user->id)
                ->where('wilayah_id', $peta->wilayah_id)
                ->exists();

            abort_unless($diizinkan, 403, 'Peta ini bukan bagian dari sampel Anda.');
        }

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
