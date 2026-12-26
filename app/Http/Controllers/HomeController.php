<?php

namespace App\Http\Controllers;

use App\Models\PetaWilkerstat;
use App\Support\LabelKode;
use App\Support\PeriodeMaster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        // Semua angka memakai periode terbaru; menjumlahkan lintas semester akan melipatgandakan desa
        $periode = PeriodeMaster::semua()->first();
        $kecamatan = $periode ? $this->kelengkapan($periode->tahun, $periode->semester) : collect();

        $stats = [
            'kecamatan'      => $kecamatan->count(),
            'desa'           => $kecamatan->sum('desa'),
            'subsls'         => $kecamatan->sum('subsls'),
            'subsls_berpeta' => $kecamatan->sum('berpeta'),
            'peta'           => $periode
                ? PetaWilkerstat::where('tahun', $periode->tahun)->where('semester', $periode->semester)->count()
                : 0,
        ];

        $stats['persen'] = $this->persen($stats['subsls_berpeta'], $stats['subsls']);

        // Peta yang terakhir diunggah, sebagai info "apa yang baru" di beranda
        $petaTerbaru = PetaWilkerstat::with('wilayah:id,nama_wilayah', 'uploader:id,name')
            ->latest()
            ->limit(5)
            ->get();

        return view('home.index', compact('periode', 'kecamatan', 'stats', 'petaTerbaru'));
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
                $k->persen = $this->persen($k->berpeta, $k->subsls);
            });
    }

    private function persen(int $bagian, int $total): float
    {
        return $total ? round($bagian / $total * 100, 1) : 0;
    }
}
