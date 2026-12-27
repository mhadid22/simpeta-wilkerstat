<?php

namespace App\Support;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\SatuanKerja;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;

/**
 * File Master SubSLS menentukan desa dan SubSLS yang ada pada satu periode, sekaligus sumber
 * jumlah SLS, NonSLS, dan SubSLS per desa. Periode lain tidak disentuh.
 */
class ImportSubSls extends ImportMaster
{
    public const JENIS = self::SUBSLS;

    public const KUNCI = 'idsubsls';

    protected const DIGIT = 16;

    public const WAJIB = ['semester', 'idsubsls', 'nmkec', 'nmdesa', 'nmsls', 'jenis', ...MasterSubSls::JUMLAH];

    /** Kolom file yang menjadi milik desa, bukan SubSLS. */
    private const NAMA_DESA = ['nmprov', 'nmkab', 'nmkec', 'nmdesa'];

    protected const KOLOM = [
        'nmprov' => ['teks?', 255], 'nmkab' => ['teks?', 255], 'nmkec' => ['teks', 255], 'nmdesa' => ['teks', 255],
        'nmsls' => ['teks', 255], 'nama_ketua' => ['teks?', 255], 'jenis' => ['jenis', 30],
        'klas' => ['angka?', 255], 'dominan' => ['angka?', 255],
        'jumlah_kk' => ['jumlah', MasterSubSls::MAKS_JUMLAH], 'jumlah_bstt' => ['jumlah', MasterSubSls::MAKS_JUMLAH],
        'jumlah_bsbtt' => ['jumlah', MasterSubSls::MAKS_JUMLAH], 'jumlah_bsttk' => ['jumlah', MasterSubSls::MAKS_JUMLAH],
        'jumlah_bku' => ['jumlah', MasterSubSls::MAKS_JUMLAH], 'jumlah_usaha' => ['jumlah', MasterSubSls::MAKS_JUMLAH],
        'jumlah_muatan' => ['jumlah', MasterSubSls::MAKS_JUMLAH],
    ];

    protected const POTONGAN = parent::POTONGAN + ['kdsls' => [10, 4], 'kdsubsls' => [14, 2]];

    public function periodeAda(int $tahun, string $semester): bool
    {
        return self::subSlsLama($tahun, $semester)->exists();
    }

    protected function periksaKode(string $per, string $kode, array $b): ?array
    {
        // Excel hanya menyimpan 15 digit angka, jadi digit ke-16 tidak bisa dipercaya
        if (is_int($b[self::KUNCI] ?? null) || is_float($b[self::KUNCI] ?? null)) {
            return ['Format idsubsls bukan Teks', 'Format kolom idsubsls harus Teks (sel ini berformat Angka)'];
        }

        return parent::periksaKode($per, $kode, $b);
    }

    public function ringkas(int $tahun, string $semester, array $baris): array
    {
        $beda = $this->bedaSubSls($tahun, $semester, $baris);
        $bedaDesa = $this->bedaDesa($tahun, $semester, $baris);

        return [
            'baru' => count($beda['baru']),
            'berubah' => count($beda['berubah']),
            'tetap' => count($baris) - count($beda['baru']) - count($beda['berubah']),
            'hapus' => $beda['hapus']->count(),
            'desa' => count($bedaDesa['desa']),
            'desa_baru' => count($bedaDesa['baru']),
            'desa_berubah' => count($bedaDesa['berubah']),
            'desa_hapus' => $bedaDesa['hapus']->count(),
            'peta_terkait' => $beda['hapus']->isEmpty() ? 0 : DB::table('peta_wilkerstats')
                ->where('tahun', $tahun)->where('semester', $semester)
                ->whereIn('idsubsls', $beda['hapus']->pluck('idsubsls'))->count(),
            'daftar_hapus' => $beda['hapus']->take(100)->map(fn ($r) => ['kode' => $r->idsubsls, 'nama' => $r->nmsls])->values()->all(),
        ];
    }

    /** Baris yang tidak ada di file hanya dihapus bila $hapus true; peta dan berkasnya tidak pernah ikut terhapus. */
    public function terapkan(int $tahun, string $semester, array $baris, bool $hapus, ?int $userId = null): void
    {
        DB::transaction(function () use ($tahun, $semester, $baris, $hapus, $userId) {
            $beda = $this->bedaSubSls($tahun, $semester, $baris);
            $bedaDesa = $this->bedaDesa($tahun, $semester, $baris);

            $this->simpanDesa($tahun, $semester, $bedaDesa, $userId);
            $this->simpanSubSls($tahun, $semester, array_intersect_key($baris, array_flip([...$beda['baru'], ...$beda['berubah']])));

            if ($hapus) {
                $beda['hapus']->pluck('id')->chunk(500)->each(fn ($id) => MasterSubSls::whereIn('id', $id)->delete());
                $bedaDesa['hapus']->pluck('id')->chunk(500)->each(fn ($id) => MasterFileDesa::whereIn('id', $id)->delete());
            }
        });
    }

    private function bedaSubSls(int $tahun, string $semester, array $baris): array
    {
        $lama = self::subSlsLama($tahun, $semester)->orderBy('idsubsls')->get()->keyBy('idsubsls');

        return self::bandingkan($lama, $baris, self::NAMA_DESA);
    }

    /**
     * Susun desa dari baris SubSLS, lalu bandingkan dengan database.
     *
     * @return array{desa: array<array<string, mixed>>, baru: list<string>, berubah: list<string>, hapus: \Illuminate\Support\Collection<string, object>}
     */
    private function bedaDesa(int $tahun, string $semester, array $baris): array
    {
        $lama = self::desaLama($tahun, $semester);
        $desa = $sls = [];

        foreach ($baris as $kode => $nilai) {
            $kode = (string) $kode;
            $id = substr($kode, 0, 10);
            $desa[$id] ??= array_map(fn ($k) => $nilai[$k] ?? null, array_combine(self::NAMA_DESA, self::NAMA_DESA))
                + ['jml_sls' => 0, 'jml_nonsls' => 0, 'jml_subsls' => 0];
            $desa[$id]['jml_subsls']++;

            // Satu SLS bisa terpecah menjadi beberapa SubSLS, jadi yang dihitung kode SLS berbeda
            $jenis = $nilai['jenis'] === MasterSubSls::SLS ? 'jml_sls' : 'jml_nonsls';
            $sls[$id][$jenis][substr($kode, 10, 4)] = true;
        }

        $namaKab = Wilayah::where('level', 'kabupaten')->pluck('nama_wilayah', 'kode_wilayah');

        foreach ($desa as $id => &$d) {
            foreach ($sls[$id] as $jenis => $kode) {
                $d[$jenis] = count($kode);
            }

            // MFD adalah master wilayah: nama dari file MFD tidak ditimpa nama dari file SubSLS
            if (($ada = $lama[$id] ?? null)?->status_desa !== null) {
                $d = ['nmkab' => $ada->nmkab, 'nmkec' => $ada->nmkec, 'nmdesa' => $ada->nmdesa] + $d;
            }
            $kab = substr((string) $id, 0, 4);
            $d['nmkab'] ??= $ada?->nmkab ?? $namaKab[$kab] ?? "KABUPATEN {$kab}";
        }
        unset($d);

        return ['desa' => $desa] + self::bandingkan($lama, $desa, ['nmprov']);
    }

    /** @param array{desa: array<array<string, mixed>>, baru: list<string>, berubah: list<string>} $beda */
    private function simpanDesa(int $tahun, string $semester, array $beda, ?int $userId): void
    {
        SatuanKerja::firstOrCreate(
            ['kode_satker' => config('atlas.kode_kabupaten')],
            ['nama_satker' => 'BPS Kabupaten Sorong Selatan'],
        );

        $idWilayah = self::simpanWilayah($tahun, $semester, $beda['desa']);
        $data = [];

        foreach ([...$beda['baru'], ...$beda['berubah']] as $kode) {
            $nilai = $beda['desa'][$kode];
            unset($nilai['nmprov']);
            $data[] = [
                'iddesa' => $kode, 'tahun' => $tahun, 'semester' => $semester,
                'wilayah_id' => $idWilayah[$kode],
                'kdkab' => (int) substr($kode, 2, 2), 'kdkec' => (int) substr($kode, 4, 3), 'kddesa' => (int) substr($kode, 7, 3),
                'updated_by' => $userId,
            ] + $nilai;
        }

        // Kolom dari file MFD (status_desa dan sebagainya) tidak ikut ditulis, jadi tidak hilang
        foreach (array_chunk($data, 500) as $potong) {
            MasterFileDesa::upsert($potong, ['iddesa', 'tahun', 'semester']);
        }
    }

    private function simpanSubSls(int $tahun, string $semester, array $ditulis): void
    {
        $idDesa = self::desaLama($tahun, $semester)->pluck('id', 'iddesa');
        $data = [];

        foreach ($ditulis as $kode => $nilai) {
            $kode = (string) $kode;
            $data[] = [
                'idsubsls' => $kode, 'master_file_desa_id' => $idDesa[substr($kode, 0, 10)],
                'kdsls' => substr($kode, 10, 4), 'kdsubsls' => substr($kode, 14, 2),
            ] + array_diff_key($nilai, array_flip(self::NAMA_DESA));
        }

        foreach (array_chunk($data, 500) as $potong) {
            MasterSubSls::upsert($potong, ['idsubsls', 'master_file_desa_id']);
        }

        // Peta yang tautannya lepas karena SubSLS-nya pernah dihapus ditautkan lagi
        DB::table('peta_wilkerstats as p')
            ->join('master_sub_sls as s', 's.idsubsls', '=', 'p.idsubsls')
            ->join('master_file_desas as m', 'm.id', '=', 's.master_file_desa_id')
            ->where('m.tahun', $tahun)->where('m.semester', $semester)
            ->where('p.tahun', $tahun)->where('p.semester', $semester)
            ->whereNull('p.master_sub_sls_id')
            ->update(['p.master_sub_sls_id' => DB::raw('s.id')]);
    }
}
