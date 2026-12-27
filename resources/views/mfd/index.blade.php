@extends('layouts.app')
@section('title', 'Master File Desa')

@section('content')
<div x-data>
    <div class="flex flex-wrap items-center justify-end gap-2 mb-4">
        @include('master.periode')
        @if (auth()->user()->isAdministrator())
            <button type="button" @click="$dispatch('buka-unggah')"
                    class="inline-flex items-center gap-2 bg-aksen text-white rounded-lg px-4 py-2 text-sm hover:bg-aksen-kuat whitespace-nowrap">
                <x-ikon.unggah /> Unggah File MFD
            </button>
        @endif
    </div>

    @if ($tanpaStatus)
        <p class="mb-4 bg-peringatan-latar border border-peringatan/40 text-peringatan text-sm px-4 py-2 rounded-lg">
            {{ $tanpaStatus }} desa belum punya Status Desa dan Status Pembentukan.
            Unggah file MFD periode ini untuk melengkapinya.
        </p>
    @endif

    <div class="bg-permukaan rounded-xl shadow p-4 overflow-hidden">
        <table id="mfd-table" class="w-full text-sm [&_td]:whitespace-nowrap"
               data-url="{{ route('mfd.data') }}" data-tahun="{{ $tahun }}" data-semester="{{ $semester }}">
            <thead>
                <tr class="text-left text-teks-2 border-b">
                    @foreach (['ID Desa', 'Kecamatan', 'Desa', 'Status Desa', 'Status Pembentukan', 'Jumlah SLS', 'Jumlah NonSLS', 'Jumlah SubSLS'] as $kolom)
                        <th class="py-2 px-2">{{ $kolom }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    @if (auth()->user()->isAdministrator())
        @include('master.unggah', ['label' => 'MFD', 'jenis' => 'mfd', 'rute' => 'mfd'])
    @endif
</div>
@endsection

@push('scripts')
    @vite('resources/js/mfd.js')
@endpush
