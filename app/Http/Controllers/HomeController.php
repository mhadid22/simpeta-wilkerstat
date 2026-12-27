<?php

namespace App\Http\Controllers;

use App\Models\PetaWilkerstat;
use App\Support\LabelKode;
use App\Support\PeriodeMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        // Semua angka memakai satu periode; menjumlahkan lintas semester akan melipatgandakan desa
        $semuaPeriode = PeriodeMaster::kelengkapan();
        $periode = $this->pilihPeriode($request, $semuaPeriode);
        $kecamatan = $periode?->subsls ? $this->kelengkapan($periode->tahun, $periode->semester) : collect();

        $stats = [
            'kecamatan'      => $kecamatan->count(),
            'desa'           => $kecamatan->sum('desa'),
            'subsls'         => $periode->subsls ?? 0,
            'subsls_berpeta' => $periode->berpeta ?? 0,
            'peta'           => $periode->peta ?? 0,
            'persen'         => $periode->persen ?? 0,
        ];

        // Peta yang terakhir diunggah pada periode ini, sebagai info "apa yang baru" di beranda
        $petaTerbaru = $periode
            ? PetaWilkerstat::with('wilayah:id,nama_wilayah', 'uploader:id,name')
                ->where('tahun', $periode->tahun)->where('semester', $periode->semester)
                ->latest()->limit(5)->get()
            : collect();

        return view('home.index', compact('semuaPeriode', 'periode', 'kecamatan', 'stats', 'petaTerbaru') + [
            'tahunOptions' => $semuaPeriode->pluck('tahun')->unique()->values(),
            'semesterOptions' => $semuaPeriode->where('tahun', $periode?->tahun)->pluck('semester')->sort()->values(),
        ]);
    }

    /**
     * Periode dari ?tahun=&semester=. Tahun saja berarti semester terbarunya; yang tidak dikenal
     * kembali ke periode terbaru.
     */
    private function pilihPeriode(Request $request, Collection $semua): ?object
    {
        ['tahun' => $tahun, 'semester' => $semester] = array_map(
            fn ($v) => is_string($v) ? $v : '',
            ['tahun' => $request->query('tahun'), 'semester' => $request->query('semester')],
        );

        return $semester === '' ? $semua->firstWhere('tahun', $tahun) ?? $semua->first()
            : $semua["{$tahun}_{$semester}"] ?? $semua->first();
    }

    /**
     * Jumlah SubSLS dan yang sudah punya peta pada periode yang sama, per kecamatan.
     *
     * @return Collection<int, object{kode: string, label: string, desa: int, subsls: int, berpeta: int, persen: float}>
     */
    private function kelengkapan(int $tahun, string $semester): Collection
    {
        return DB::table('master_file_desas as m')
            ->leftJoin('master_sub_sls as s', 's.master_file_desa_id', '=', 'm.id')
            ->leftJoin('peta_wilkerstats as p', fn ($j) => $j->on('p.idsubsls', '=', 's.idsubsls')
                ->on('p.tahun', '=', 'm.tahun')->on('p.semester', '=', 'm.semester'))
            ->where('m.tahun', $tahun)->where('m.semester', $semester)
            ->groupByRaw('SUBSTR(m.iddesa, 1, 7)')
            ->orderBy('kode')
            ->selectRaw('SUBSTR(m.iddesa, 1, 7) as kode, MAX(m.nmkec) as nama, COUNT(DISTINCT m.id) as desa,
                COUNT(DISTINCT s.id) as subsls, COUNT(DISTINCT CASE WHEN p.id IS NOT NULL THEN s.id END) as berpeta')
            ->get()
            ->each(function ($k) {
                $k->label = LabelKode::kecamatan($k->kode, $k->nama);
                $k->persen = PeriodeMaster::persen($k->berpeta, $k->subsls);
            });
    }
}
