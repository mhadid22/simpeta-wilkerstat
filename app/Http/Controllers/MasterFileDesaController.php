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
        $periode = MasterFileDesa::select('tahun', 'semester')->distinct()
            ->orderByDesc('tahun')->orderByDesc('semester')->toBase()->get();
        $tahunOptions = $periode->pluck('tahun')->unique()->values();
        $wilayahOptions = Wilayah::where('level', 'desa')->orderBy('nama_wilayah')->get(['id', 'nama_wilayah']);

        $tahun = $request->integer('tahun') ?: $tahunOptions->first();
        // Tanpa pilihan pengguna, pakai semester terbaru yang ada datanya
        $semester = in_array($request->input('semester'), ['1', '2'], true)
            ? $request->input('semester')
            : (string) ($periode->firstWhere('tahun', $tahun)?->semester ?? '2');

        return view('mfd.index', compact('tahunOptions', 'wilayahOptions', 'tahun', 'semester'));
    }

    /**
     * Endpoint AJAX untuk server-side DataTables.
     */
    public function data(Request $request): JsonResponse
    {
        $isAdmin = $request->user()->isAdministrator();

        // Jumlah SubSLS & KK dihitung di database; baris SubSLS (termasuk nama ketua)
        // tidak perlu dimuat maupun dikirim ke browser.
        $query = MasterFileDesa::query()
            ->select(['id', 'iddesa', 'nmdesa', 'nmkec', 'jml_sls'])
            ->withCount('subSls')
            ->withSum('subSls', 'jumlah_kk')
            ->when($request->tahun, fn ($q) => $q->where('tahun', $request->tahun))
            ->when($request->semester, fn ($q) => $q->where('semester', $request->semester));

        return DataTables::of($query)
            ->addColumn('jumlah_subsls', fn (MasterFileDesa $row) => (int) $row->sub_sls_count)
            ->addColumn('total_kk', fn (MasterFileDesa $row) => (int) $row->sub_sls_sum_jumlah_kk)
            ->addColumn('aksi', fn (MasterFileDesa $row) => $isAdmin
                ? view('mfd.partials.aksi', ['mfd' => $row])->render()
                : '')
            ->only(['iddesa', 'nmdesa', 'nmkec', 'jml_sls', 'jumlah_subsls', 'total_kk', 'aksi'])
            ->rawColumns(['aksi'])
            ->make(true);
    }

    /** Isi form ubah (administrator). */
    public function show(MasterFileDesa $mfd): JsonResponse
    {
        return response()->json($mfd->only([
            'wilayah_id', 'iddesa', 'nmdesa', 'kdkab', 'nmkab', 'kdkec', 'nmkec', 'kddesa',
            'klas', 'jml_sls', 'jml_subsls', 'tahun', 'semester',
        ]));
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
