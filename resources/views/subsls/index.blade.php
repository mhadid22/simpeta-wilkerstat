@extends('layouts.app')
@section('title', 'Master SubSLS')

@section('content')
@php
    $admin = auth()->user()->isAdministrator();
    $jumlah = [
        'jumlah_kk' => ['Jumlah KK', null],
        'jumlah_bstt' => ['Jumlah BSTT', 'Bangunan Sensus Tempat Tinggal'],
        'jumlah_bsbtt' => ['Jumlah BSBTT', 'Bangunan Sensus Bukan Tempat Tinggal'],
        'jumlah_bsttk' => ['Jumlah BSTTK', 'Bangunan Sensus Tempat Tinggal Khusus'],
        'jumlah_bku' => ['Jumlah BKU', 'Bangunan Khusus Usaha'],
        'jumlah_usaha' => ['Jumlah Usaha', null],
        'jumlah_muatan' => ['Jumlah Muatan', null],
    ];
@endphp
<div x-data="ubahSubSls('{{ route('subsls.index') }}')" @ubah-subsls.window="buka($event.detail)" @keydown.escape.window="baris = null">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <h1 class="text-xl font-bold text-teks">Master SubSLS</h1>

        <div class="flex flex-wrap items-center gap-2">
            @include('master.periode')
            @if ($admin)
                <button type="button" @click="$dispatch('buka-unggah')"
                        class="bg-aksen text-white rounded-lg px-4 py-2 text-sm hover:bg-aksen-kuat whitespace-nowrap">
                    Unggah File SubSLS
                </button>
            @endif
        </div>
    </div>

    <p role="status" x-show="pesan" x-cloak x-text="pesan"
       class="mb-4 bg-sukses-latar border border-sukses/40 text-sukses text-sm px-4 py-2 rounded-lg"></p>

    <div class="bg-permukaan rounded-xl shadow p-4 overflow-hidden">
        <table id="subsls-table" class="w-full text-sm whitespace-nowrap"
               data-url="{{ route('subsls.data') }}" data-tahun="{{ $tahun }}" data-semester="{{ $semester }}"
               data-jumlah='@json(array_keys($jumlah))' data-admin="{{ $admin ? '1' : '0' }}">
            <thead>
                <tr class="text-left text-teks-2 border-b">
                    @foreach (['ID SubSLS', 'Kecamatan', 'Desa', 'SLS', 'Kode SubSLS', 'Jenis SLS'] as $kolom)
                        <th class="py-2 px-2">{{ $kolom }}</th>
                    @endforeach
                    @foreach ($jumlah as [$judul, $kepanjangan])
                        <th class="py-2 px-2">
                            {{ $judul }}
                            @if ($kepanjangan)
                                <button type="button" data-tip="{{ $kepanjangan }}" aria-label="{{ $kepanjangan }}"
                                        class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-teks-2 text-[10px] font-bold leading-none">?</button>
                            @endif
                        </th>
                    @endforeach
                    @if ($admin)
                        <th class="py-2 px-2">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    @if ($admin)
        {{-- Modal ubah jumlah --}}
        <template x-if="baris">
            <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" @click.self="baris = null">
                <form role="dialog" aria-modal="true" aria-label="Ubah jumlah SubSLS" novalidate
                      @submit.prevent="simpan('{{ csrf_token() }}')"
                      class="bg-permukaan rounded-xl max-w-lg w-full p-6 max-h-full overflow-y-auto">
                    <h3 class="font-semibold text-teks mb-4">Ubah Jumlah SubSLS</h3>

                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm mb-4">
                        @foreach (['idsubsls' => 'ID SubSLS', 'kecamatan' => 'Kecamatan', 'desa' => 'Desa', 'sls' => 'SLS', 'kode_subsls' => 'Kode SubSLS', 'jenis' => 'Jenis SLS'] as $kolom => $judul)
                            <dt class="text-teks-2">{{ $judul }}</dt>
                            <dd class="text-teks" x-text="baris.{{ $kolom }} ?? '-'"></dd>
                        @endforeach
                    </dl>

                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($jumlah as $kolom => [$judul])
                            <div>
                                <label for="ubah-{{ $kolom }}" class="block text-sm text-teks-2 mb-1">{{ $judul }}</label>
                                <input id="ubah-{{ $kolom }}" type="number" min="0" step="1" x-model="form.{{ $kolom }}"
                                       :aria-invalid="!!galat.{{ $kolom }}" aria-describedby="galat-{{ $kolom }}"
                                       class="w-full border rounded-lg px-3 py-2 text-sm aria-invalid:border-bahaya">
                                <p id="galat-{{ $kolom }}" x-show="galat.{{ $kolom }}" x-text="galat.{{ $kolom }}?.[0]" class="text-xs text-bahaya mt-1"></p>
                            </div>
                        @endforeach
                    </div>

                    <p x-show="pesanGalat" x-text="pesanGalat" role="alert"
                       class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2 mt-4"></p>

                    <div class="flex justify-end gap-2 pt-4">
                        <button type="button" @click="baris = null" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                        <button type="submit" :disabled="menyimpan" x-text="menyimpan ? 'Menyimpan…' : 'Simpan'"
                                class="px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat disabled:opacity-50"></button>
                    </div>
                </form>
            </div>
        </template>

        @include('master.unggah', ['label' => 'SubSLS', 'jenis' => 'msubsls', 'rute' => 'subsls'])
    @endif
</div>
@endsection

@push('scripts')
    @vite('resources/js/subsls.js')
@endpush
