<?php

namespace App\Support;

use App\Models\MasterFileDesa;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Periode (tahun dan semester) yang punya data Master File Desa. */
class PeriodeMaster
{
    /** @return Collection<int, object{tahun: int, semester: string}> terbaru lebih dulu */
    public static function semua(): Collection
    {
        return MasterFileDesa::select('tahun', 'semester')->distinct()
            ->orderByDesc('tahun')->orderByDesc('semester')->toBase()->get();
    }

    /**
     * Pilihan filter di halaman Master. Tanpa pilihan pengguna, periode terbaru yang dipakai.
     *
     * @return array{tahunOptions: Collection<int, int>, tahun: ?int, semester: string}
     */
    public static function dariRequest(Request $request): array
    {
        $periode = self::semua();
        $tahunOptions = $periode->pluck('tahun')->unique()->values();
        $tahun = $request->integer('tahun') ?: $tahunOptions->first();
        $semester = in_array($request->input('semester'), ['1', '2'], true)
            ? $request->input('semester')
            : (string) ($periode->firstWhere('tahun', $tahun)?->semester ?? '2');

        return compact('tahunOptions', 'tahun', 'semester');
    }

    /**
     * Kelengkapan peta tiap periode yang punya SubSLS atau peta, terbaru lebih dulu.
     * subsls bernilai 0 bila petanya ada tetapi Master SubSLS periode itu belum diunggah.
     *
     * @return Collection<string, object{tahun: int, semester: string, subsls: int, berpeta: int, peta: int, persen: float}> berkunci "2026_1"
     */
    public static function kelengkapan(): Collection
    {
        $peta = DB::table('peta_wilkerstats')->groupBy('tahun', 'semester')
            ->selectRaw('tahun, semester, 0 as subsls, 0 as berpeta, COUNT(*) as peta')->get();

        $subSls = DB::table('master_file_desas as m')
            ->join('master_sub_sls as s', 's.master_file_desa_id', '=', 'm.id')
            ->leftJoin('peta_wilkerstats as p', fn ($j) => $j->on('p.idsubsls', '=', 's.idsubsls')
                ->on('p.tahun', '=', 'm.tahun')->on('p.semester', '=', 'm.semester'))
            ->groupBy('m.tahun', 'm.semester')
            ->selectRaw('m.tahun, m.semester, COUNT(DISTINCT s.id) as subsls,
                COUNT(DISTINCT CASE WHEN p.id IS NOT NULL THEN s.id END) as berpeta')
            ->get();

        $kunci = fn ($p) => "{$p->tahun}_{$p->semester}";
        $peta = $peta->keyBy($kunci);

        return $peta->merge($subSls->keyBy($kunci))
            ->each(function ($p, $k) use ($peta) {
                $p->tahun = (int) $p->tahun; // kolom YEAR dibaca sebagai teks
                $p->peta = $peta[$k]->peta ?? 0;
                $p->persen = self::persen($p->berpeta, $p->subsls);
            })
            ->sortKeysDesc();
    }

    public static function persen(int $bagian, int $total): float
    {
        return $total ? round($bagian / $total * 100, 1) : 0;
    }
}
