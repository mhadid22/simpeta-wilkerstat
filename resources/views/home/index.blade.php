@extends('layouts.app')
@section('title', 'Beranda')

@section('content')

    {{-- Banner sambutan --}}
    <div class="bg-gradient-to-r from-[#123B63] to-hijau rounded-2xl px-8 py-10 text-center text-white mb-6">
        <h2 class="text-3xl font-bold">Selamat Datang di {{ config('app.name') }}</h2>
        <p class="mt-2 text-white">
            Arsip Terpadu Layout dan Aktualisasi Spasial — BPS Kabupaten Sorong Selatan
        </p>
    </div>

    @if ($periode)
        @php($namaPeriode = "{$periode->tahun} Semester {$periode->semester}")
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <h2 class="text-lg font-bold text-teks">Data Periode {{ $namaPeriode }}</h2>
            @include('master.periode', ['tahun' => $periode->tahun, 'semester' => $periode->semester])
        </div>

        {{-- Kartu statistik --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            @foreach ([
                ['Kecamatan', $stats['kecamatan'], null],
                ['Data Master File Desa', $stats['desa'], null],
                ['SubSLS Sudah Ada Petanya', $stats['subsls_berpeta'], $stats['subsls']],
                ['Peta Wilkerstat Tersimpan', $stats['peta'], null],
            ] as [$judul, $nilai, $dari])
                <div class="bg-permukaan rounded-xl shadow p-5">
                    <p class="text-sm text-teks-2">{{ $judul }}</p>
                    <p class="text-3xl font-bold text-tautan mt-1">{{ $nilai }}@if ($dari !== null)<span class="text-base font-medium text-teks-2"> / {{ $dari }}</span>@endif</p>
                </div>
            @endforeach
        </div>

        {{-- Kelengkapan peta --}}
        <h2 class="text-lg font-bold text-teks mb-3">Kelengkapan Peta per Kecamatan ({{ $namaPeriode }})</h2>
        @if ($kecamatan->isEmpty())
            <p class="bg-permukaan rounded-xl shadow px-5 py-6 text-center text-sm text-teks-2 mb-8">
                Master SubSLS periode ini belum diunggah, jadi kelengkapannya belum bisa dihitung.
            </p>
        @else
        <div class="bg-permukaan rounded-xl shadow overflow-x-auto mb-8">
            <table class="w-full text-sm min-w-[560px]">
                <thead>
                    <tr class="text-left text-teks-2 border-b">
                        <th class="py-3 px-4">Kecamatan</th>
                        <th class="py-3 px-4 text-right">Jumlah SubSLS</th>
                        <th class="py-3 px-4 text-right">Sudah ada peta</th>
                        <th class="py-3 px-4 w-2/5">Kelengkapan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kecamatan as $k)
                        {{-- Tautan di sel pertama melebar menutupi seluruh baris --}}
                        <tr class="relative border-b hover:bg-permukaan-2">
                            <td class="py-2.5 px-4">
                                <a href="{{ route('peta.index', ['prov' => substr($k->kode, 0, 2), 'kab' => substr($k->kode, 2, 2), 'kec' => substr($k->kode, 4, 3), 'periode' => "{$periode->tahun}_{$periode->semester}"]) }}"
                                   class="font-medium text-tautan hover:underline after:absolute after:inset-0">{{ $k->label }}</a>
                            </td>
                            <td class="py-2.5 px-4 text-right">{{ $k->subsls }}</td>
                            <td class="py-2.5 px-4 text-right">{{ $k->berpeta }}</td>
                            <td class="py-2.5 px-4">@include('home.persen', ['persen' => $k->persen, 'nama' => $k->label])</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-semibold">
                        <td class="py-3 px-4">Total kabupaten</td>
                        <td class="py-3 px-4 text-right">{{ $stats['subsls'] }}</td>
                        <td class="py-3 px-4 text-right">{{ $stats['subsls_berpeta'] }}</td>
                        <td class="py-3 px-4">@include('home.persen', ['persen' => $stats['persen'], 'nama' => 'Total kabupaten'])</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif

        {{-- Ringkasan semua periode --}}
        <h2 class="text-lg font-bold text-teks mb-3">Ringkasan per Periode</h2>
        <div class="bg-permukaan rounded-xl shadow overflow-x-auto mb-8">
            <table class="w-full text-sm min-w-[720px]">
                <thead>
                    <tr class="text-left text-teks-2 border-b">
                        <th class="py-3 px-4">Periode</th>
                        <th class="py-3 px-4 text-right">Jumlah SubSLS</th>
                        <th class="py-3 px-4 text-right">Sudah ada peta</th>
                        <th class="py-3 px-4 text-right">Belum ada peta</th>
                        <th class="py-3 px-4 w-1/4">Kelengkapan</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($semuaPeriode as $p)
                        @php($dipilih = $p === $periode)
                        <tr class="relative border-b last:border-0 hover:bg-permukaan-2 {{ $dipilih ? 'bg-permukaan-2' : '' }}">
                            <td class="py-2.5 px-4 whitespace-nowrap">
                                <a href="{{ route('home', ['tahun' => $p->tahun, 'semester' => $p->semester]) }}" @if ($dipilih) aria-current="true" @endif
                                   class="font-medium text-tautan hover:underline after:absolute after:inset-0">{{ $p->tahun }} Semester {{ $p->semester }}</a>
                                @if ($dipilih)<span class="text-xs text-teks-2">(dipilih)</span>@endif
                            </td>
                            @if ($p->subsls)
                                <td class="py-2.5 px-4 text-right">{{ $p->subsls }}</td>
                                <td class="py-2.5 px-4 text-right">{{ $p->berpeta }}</td>
                                <td class="py-2.5 px-4 text-right">{{ $p->subsls - $p->berpeta }}</td>
                                <td class="py-2.5 px-4">@include('home.persen', ['persen' => $p->persen, 'nama' => "{$p->tahun} Semester {$p->semester}"])</td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    @if (! $p->berpeta)
                                        <span class="text-bahaya">Belum ada peta</span>
                                    @elseif ($p->berpeta < $p->subsls)
                                        <span class="text-peringatan">Sebagian</span>
                                    @else
                                        <span class="text-sukses">Lengkap</span>
                                    @endif
                                </td>
                            @else
                                <td colspan="5" class="py-2.5 px-4 text-teks-2">Master SubSLS belum diunggah ({{ $p->peta }} peta tersimpan)</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-permukaan rounded-xl shadow px-5 py-10 text-center text-sm text-teks-2 mb-8">
            Belum ada data Master SubSLS.
            @if (auth()->user()->isAdministrator())
                <a href="{{ route('subsls.index') }}" class="text-tautan hover:underline">Unggah file Master SubSLS</a> untuk memulai.
            @endif
        </div>
    @endif

    {{-- Peta terbaru --}}
    <h2 class="text-lg font-bold text-teks mb-3">Peta Terbaru Diunggah{{ $periode ? " ({$namaPeriode})" : '' }}</h2>
    <div class="bg-permukaan rounded-xl shadow divide-y">
        @forelse ($petaTerbaru as $peta)
            <div class="flex items-center justify-between px-5 py-3">
                <div>
                    <p class="font-medium text-teks">{{ $peta->wilayah->nama_wilayah }}</p>
                    <p class="text-xs text-teks-2">
                        {{ $peta->nama_kegiatan ?? 'Umum' }} · Tahun {{ $peta->tahun }} Semester {{ $peta->semester }}
                        · diunggah oleh {{ $peta->uploader?->name ?? '-' }}
                    </p>
                </div>
                <span class="text-xs text-teks-2">{{ $peta->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <p class="px-5 py-6 text-center text-sm text-teks-2">Belum ada peta yang diunggah{{ $periode ? ' untuk periode ini' : '' }}.</p>
        @endforelse
    </div>
@endsection
