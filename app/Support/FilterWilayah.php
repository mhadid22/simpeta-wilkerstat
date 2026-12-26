<?php

namespace App\Support;

use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filter bertingkat Provinsi > Kabupaten > Kecamatan > Desa > SLS > SubSLS.
 * Pilihan boleh berhenti di level mana pun; hasilnya awalan kode SubSLS 16 digit.
 */
class FilterWilayah
{
    /** parameter URL => [label, jumlah digit, level di tabel wilayahs] */
    private const LEVEL = [
        'prov' => ['Provinsi', 2, 'provinsi'],
        'kab' => ['Kabupaten/Kota', 2, 'kabupaten'],
        'kec' => ['Kecamatan', 3, 'kecamatan'],
        'desa' => ['Desa', 3, 'desa'],
        'sls' => ['SLS', 4, null],
        'subsls' => ['SubSLS', 2, null],
    ];

    /** Kode gabungan sampai level terdalam yang dipilih, kosong bila belum memilih. */
    public readonly string $awalan;

    /** @var list<array{param: string, label: string, opsi: array<string>, nilai: ?string, aktif: bool}> */
    public readonly array $dropdown;

    public function __construct(Request $request)
    {
        $pilihan = $request->hasAny(array_keys(self::LEVEL))
            ? $request->query()
            : config('atlas.wilayah_bawaan');

        $awalan = '';
        $dropdown = [];
        $aktif = true;

        foreach (self::LEVEL as $param => [$label, $digit, $level]) {
            $opsi = $aktif ? $this->opsi($awalan, $digit, $level) : [];
            $nilai = $pilihan[$param] ?? null;
            // Kode yang tidak dikenal, atau yang level atasnya kosong, diabaikan
            $nilai = is_string($nilai) && isset($opsi[$nilai]) ? $nilai : null;

            $dropdown[] = compact('param', 'label', 'opsi', 'nilai', 'aktif');
            $awalan .= $nilai;
            $aktif = $nilai !== null;
        }

        $this->awalan = $awalan;
        $this->dropdown = $dropdown;
    }

    /** @param Builder<PetaWilkerstat> $query */
    public function terapkan(Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->where('idsubsls', 'like', $this->awalan.'%')
            // Peta lama yang diunggah tanpa kode SubSLS hanya diketahui desanya
            ->orWhere(fn ($q) => $q->whereNull('idsubsls')
                ->whereRelation('wilayah', 'kode_wilayah', 'like', $this->awalan.'%')));
    }

    /** @return array<string> kode level ini => nama (SubSLS tidak punya nama sendiri) */
    private function opsi(string $awalan, int $digit, ?string $level): array
    {
        if ($level) {
            return Wilayah::where('level', $level)
                ->where('kode_wilayah', 'like', $awalan.'%')
                ->orderBy('kode_wilayah')
                ->pluck('nama_wilayah', 'kode_wilayah')
                ->mapWithKeys(fn ($nama, $kode) => [substr($kode, -$digit) => $nama])
                ->all();
        }

        // Kode yang sama bisa ada di beberapa periode; nama dari periode terbaru yang dipakai
        return MasterSubSls::query()
            ->join('master_file_desas as mfd', 'mfd.id', '=', 'master_sub_sls.master_file_desa_id')
            ->where('idsubsls', 'like', $awalan.'%')
            ->orderBy('idsubsls')->orderBy('mfd.tahun')->orderBy('mfd.semester')
            ->pluck('nmsls', 'idsubsls')
            ->mapWithKeys(fn ($nama, $kode) => [
                substr($kode, strlen($awalan), $digit) => $digit === 4 ? $nama : '',
            ])
            ->all();
    }
}
