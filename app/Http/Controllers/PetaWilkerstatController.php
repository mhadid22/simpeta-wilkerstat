<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePetaWilkerstatRequest;
use App\Models\PetaWilkerstat;
use App\Models\SampelKegiatan;
use App\Models\Wilayah;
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
            })->orderBy('nama_wilayah')->get();
        } else {
            $wilayahOptions = Wilayah::where('level', 'desa')
                ->orderBy('nama_wilayah')->get();
        }

        $wilayahId = $request->integer('wilayah_id') ?: $wilayahOptions->first()?->id;

        $petaQuery = PetaWilkerstat::with('wilayah', 'uploader')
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

        $path = $request->file('file_peta')->store('peta-wilkerstat', 'public');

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
        $user = $request->user();

        // Operator hanya boleh mengunduh peta dari wilayah yang menjadi sampelnya
        if ($user->isOperator()) {
            $diizinkan = SampelKegiatan::where('user_id', $user->id)
                ->where('wilayah_id', $peta->wilayah_id)
                ->exists();

            abort_unless($diizinkan, 403, 'Peta ini bukan bagian dari sampel Anda.');
        }

        abort_unless(Storage::disk('public')->exists($peta->path_file), 404, 'File peta tidak ditemukan.');

        return Storage::disk('public')->download($peta->path_file, $peta->nama_file);
    }

    public function destroy(Request $request, PetaWilkerstat $peta): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        Storage::disk('public')->delete($peta->path_file);
        $peta->delete();

        return back()->with('status', 'Peta wilkerstat berhasil dihapus.');
    }
}
