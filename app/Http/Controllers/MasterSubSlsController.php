<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSubSlsRequest;
use App\Models\MasterSubSls;
use App\Support\LabelKode;
use App\Support\PeriodeMaster;
use App\Support\TabelMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterSubSlsController extends Controller
{
    public function index(Request $request): View
    {
        return view('subsls.index', PeriodeMaster::dariRequest($request));
    }

    /** Endpoint AJAX untuk server-side DataTables. Nama ketua SLS sengaja tidak ikut dipilih. */
    public function data(Request $request): JsonResponse
    {
        $query = MasterSubSls::query()
            ->join('master_file_desas as mfd', 'mfd.id', '=', 'master_sub_sls.master_file_desa_id')
            ->where('mfd.tahun', $request->integer('tahun'))
            ->where('mfd.semester', (string) $request->string('semester'))
            ->select(['master_sub_sls.id', 'idsubsls', 'nmsls', 'jenis', 'mfd.nmkec', 'mfd.nmdesa', ...MasterSubSls::JUMLAH]);

        return TabelMaster::buat($query, [
            'idsubsls' => 'idsubsls',
            'kecamatan' => TabelMaster::sqlLabel('idsubsls', 5, 3, 'mfd.nmkec'),
            'desa' => TabelMaster::sqlLabel('idsubsls', 8, 3, 'mfd.nmdesa'),
            'sls' => TabelMaster::sqlLabel('idsubsls', 11, 4, 'nmsls'),
            'kode_subsls' => 'SUBSTR(idsubsls, 15, 2)',
            'jenis' => 'jenis',
        ], [...MasterSubSls::JUMLAH, 'id'])
            ->addColumn('kecamatan', fn (MasterSubSls $s) => LabelKode::kecamatan($s->idsubsls, $s->nmkec))
            ->addColumn('desa', fn (MasterSubSls $s) => LabelKode::desa($s->idsubsls, $s->nmdesa))
            ->addColumn('sls', fn (MasterSubSls $s) => LabelKode::sls($s->idsubsls, $s->nmsls))
            ->addColumn('kode_subsls', fn (MasterSubSls $s) => LabelKode::kodeSubSls($s->idsubsls))
            ->make(true);
    }

    public function update(UpdateSubSlsRequest $request, MasterSubSls $subsls): JsonResponse
    {
        $subsls->update($request->validated());

        return response()->json(['pesan' => "Data SubSLS {$subsls->idsubsls} berhasil diperbarui."]);
    }
}
