@extends('layouts.app')
@section('title', 'Master File Desa')

@section('content')
<div x-data>
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <h1 class="text-xl font-bold text-teks">Master File Desa</h1>

        <div class="flex flex-wrap items-center gap-2">
            @include('master.periode')
            @if (auth()->user()->isAdministrator())
                <button type="button" @click="$dispatch('buka-unggah')"
                        class="bg-aksen text-white rounded-lg px-4 py-2 text-sm hover:bg-aksen-kuat whitespace-nowrap">
                    Unggah File MFD
                </button>
            @endif
        </div>
    </div>

    <div class="bg-permukaan rounded-xl shadow p-4 overflow-hidden">
        <table id="mfd-table" class="w-full text-sm"
               data-url="{{ route('mfd.data') }}" data-tahun="{{ $tahun }}" data-semester="{{ $semester }}">
            <thead>
                <tr class="text-left text-teks-2 border-b">
                    @foreach (['ID Desa', 'Kecamatan', 'Desa', 'Jumlah SLS', 'Jumlah NonSLS', 'Jumlah SubSLS'] as $kolom)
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
