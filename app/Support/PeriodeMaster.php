<?php

namespace App\Support;

use App\Models\MasterFileDesa;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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
}
