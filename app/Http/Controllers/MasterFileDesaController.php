<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMasterFileDesaRequest;
use App\Models\MasterFileDesa;
use App\Models\Wilayah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class MasterFileDesaController extends Controller
{
    public function index(Request $request): View
    {
        // Pilihan tahun & semester diambil dari data yang sudah ada,
        // berdasarkan update terakhir oleh administrator
        $tahunOptions = MasterFileDesa::select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        $wilayahOptions = Wilayah::where('level', 'desa')->orderBy('nama_wilayah')->get();

        $tahun = $request->integer('tahun') ?: $tahunOptions->first();
        $semester = $request->input('semester', '2');

        return view('mfd.index', compact('tahunOptions', 'wilayahOptions', 'tahun', 'semester'));
    }

    /**
     * Endpoint AJAX untuk server-side DataTables.
     */
    public function data(Request $request): JsonResponse
    {
        $query = MasterFileDesa::with('wilayah', 'subSls')
            ->when($request->tahun, fn ($q) => $q->where('tahun', $request->tahun))
            ->when($request->semester, fn ($q) => $q->where('semester', $request->semester));

        return DataTables::of($query)
            ->addColumn('jumlah_subsls', fn (MasterFileDesa $row) => $row->subSls->count())
            ->addColumn('kecamatan', fn (MasterFileDesa $row) => $row->wilayah?->parent?->nama_wilayah ?? '-')
            ->addColumn('aksi', function (MasterFileDesa $row) {
                return view('mfd.partials.aksi', ['mfd' => $row])->render();
            })
            ->rawColumns(['aksi'])
            ->make(true);
    }

    public function store(StoreMasterFileDesaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['updated_by'] = $request->user()->id;

        MasterFileDesa::create($data);

        return back()->with('status', 'Data Master File Desa berhasil ditambahkan.');
    }

    public function update(StoreMasterFileDesaRequest $request, MasterFileDesa $mfd): RedirectResponse
    {
        $data = $request->validated();
        $data['updated_by'] = $request->user()->id;

        $mfd->update($data);

        return back()->with('status', 'Data Master File Desa berhasil diperbarui.');
    }

    public function destroy(Request $request, MasterFileDesa $mfd): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $mfd->delete();

        return back()->with('status', 'Data Master File Desa berhasil dihapus.');
    }
}
