<?php

namespace App\Http\Controllers;

use App\Models\MasterFileDesa;
use App\Support\LabelKode;
use App\Support\PeriodeMaster;
use App\Support\TabelMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterFileDesaController extends Controller
{
    public function index(Request $request): View
    {
        return view('mfd.index', PeriodeMaster::dariRequest($request));
    }

    /**
     * Endpoint AJAX untuk server-side DataTables.
     */
    public function data(Request $request): JsonResponse
    {
        $query = MasterFileDesa::query()
            ->select(['iddesa', 'nmkec', 'nmdesa', 'jml_sls', 'jml_nonsls', 'jml_subsls'])
            ->where('tahun', $request->integer('tahun'))
            ->where('semester', (string) $request->string('semester'));

        return TabelMaster::buat($query, [
            'iddesa' => 'iddesa',
            'kecamatan' => TabelMaster::sqlLabel('iddesa', 5, 3, 'nmkec'),
            'desa' => TabelMaster::sqlLabel('iddesa', 8, 3, 'nmdesa'),
        ], ['jml_sls', 'jml_nonsls', 'jml_subsls'])
            ->addColumn('kecamatan', fn (MasterFileDesa $m) => LabelKode::kecamatan($m->iddesa, $m->nmkec))
            ->addColumn('desa', fn (MasterFileDesa $m) => LabelKode::desa($m->iddesa, $m->nmdesa))
            ->make(true);
    }
}
