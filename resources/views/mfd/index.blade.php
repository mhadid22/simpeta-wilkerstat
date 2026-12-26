@extends('layouts.app')
@section('title', 'Master File Desa')

@section('content')
@php
    $kosong = [
        'wilayah_id' => '', 'iddesa' => '', 'nmdesa' => '', 'kdkab' => 3, 'nmkab' => 'SORONG SELATAN',
        'kdkec' => '', 'nmkec' => '', 'kddesa' => '', 'klas' => '', 'jml_sls' => 0, 'jml_subsls' => 0,
        'tahun' => $tahun, 'semester' => $semester,
    ];
    // Setelah validasi gagal, buka lagi form dengan isian sebelumnya
    $formAwal = [
        'url' => route('mfd.index'),
        'open' => $errors->any(),
        'id' => old('_mfd_id'),
        'kosong' => $kosong,
        'form' => array_merge($kosong, \Illuminate\Support\Arr::only(old(), array_keys($kosong))),
    ];
@endphp
<div x-data="mfdForm(@js($formAwal))" @mfd-ubah.window="ubah($event.detail)">

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <h1 class="text-xl font-bold text-gray-800">Master File Desa &amp; Master SubSLS</h1>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('mfd.index') }}" class="flex items-center gap-2" id="filterForm">
                <select name="tahun" class="border rounded-lg px-3 py-2 text-sm" onchange="document.getElementById('filterForm').submit()">
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected($tahun == $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <select name="semester" class="border rounded-lg px-3 py-2 text-sm" onchange="document.getElementById('filterForm').submit()">
                    <option value="1" @selected($semester == '1')>Semester 1</option>
                    <option value="2" @selected($semester == '2')>Semester 2</option>
                </select>
            </form>

            @if (auth()->user()->isAdministrator())
                <button @click="tambah()"
                        class="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-indigo-700 whitespace-nowrap">
                    + Tambah Data
                </button>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-4 overflow-x-auto">
        <table id="mfd-table" class="w-full text-sm"
               data-url="{{ route('mfd.data') }}" data-tahun="{{ $tahun }}" data-semester="{{ $semester }}"
               data-admin="{{ auth()->user()->isAdministrator() ? '1' : '0' }}">
            <thead>
                <tr class="text-left text-gray-500 border-b">
                    <th class="py-2 px-2">Kode Desa</th>
                    <th class="py-2 px-2">Nama Desa</th>
                    <th class="py-2 px-2">Kecamatan</th>
                    <th class="py-2 px-2">Jumlah SLS</th>
                    <th class="py-2 px-2">Jumlah SubSLS</th>
                    <th class="py-2 px-2">Total KK</th>
                    @if (auth()->user()->isAdministrator())
                        <th class="py-2 px-2">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    {{-- Modal tambah data MFD (admin) --}}
    @if (auth()->user()->isAdministrator())
        <div x-show="open" x-cloak
             class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
             @click.self="open = false">
            <div class="bg-white rounded-xl max-w-md w-full p-6 max-h-full overflow-y-auto">
                <h3 class="font-semibold text-gray-800 mb-4" x-text="id ? 'Ubah Data Master File Desa' : 'Tambah Data Master File Desa'"></h3>
                <p class="text-xs text-gray-400 mb-3" x-show="!id">
                    Untuk impor data massal dari file Excel BPS, gunakan perintah
                    <code class="bg-gray-100 px-1 rounded">php artisan import:wilkerstat</code> di terminal.
                    Form ini untuk menambah/menyesuaikan data satu per satu.
                </p>
                @if ($errors->any())
                    <p class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-3 py-2 mb-3">{{ $errors->first() }}</p>
                @endif
                <form method="POST" :action="action" class="space-y-3">
                    @csrf
                    <template x-if="id">
                        <div hidden>
                            <input type="hidden" name="_method" value="PUT">
                            <input type="hidden" name="_mfd_id" :value="id">
                        </div>
                    </template>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Wilayah (Desa)</label>
                        <select name="wilayah_id" x-model="form.wilayah_id" required class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">- Pilih -</option>
                            @foreach ($wilayahOptions as $w)
                                <option value="{{ $w->id }}">{{ $w->nama_wilayah }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Kode Desa (iddesa)</label>
                            <input type="text" name="iddesa" x-model="form.iddesa" placeholder="contoh: 9203010001" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Nama Desa</label>
                            <input type="text" name="nmdesa" x-model="form.nmdesa" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Kode Kab.</label>
                            <input type="number" name="kdkab" x-model="form.kdkab" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Nama Kab.</label>
                            <input type="text" name="nmkab" x-model="form.nmkab" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Kode Kec.</label>
                            <input type="number" name="kdkec" x-model="form.kdkec" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Nama Kec.</label>
                            <input type="text" name="nmkec" x-model="form.nmkec" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Kode Desa (angka)</label>
                            <input type="number" name="kddesa" x-model="form.kddesa" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Klasifikasi</label>
                            <input type="number" name="klas" x-model="form.klas" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Jumlah SLS</label>
                            <input type="number" name="jml_sls" x-model="form.jml_sls" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Jumlah SubSLS</label>
                            <input type="number" name="jml_subsls" x-model="form.jml_subsls" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Tahun</label>
                            <input type="number" name="tahun" x-model="form.tahun" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Semester</label>
                            <select name="semester" x-model="form.semester" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="1">1</option>
                                <option value="2">2</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="open = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                        <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    @vite('resources/js/mfd.js')
@endpush
