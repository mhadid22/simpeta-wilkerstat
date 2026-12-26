@extends('layouts.app')
@section('title', 'Beranda')

@section('content')

    {{-- Banner sambutan --}}
    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-2xl px-8 py-10 text-center text-white mb-6">
        <h1 class="text-3xl font-bold">Selamat Datang di {{ config('app.name') }}</h1>
        <p class="mt-2 text-indigo-100">
            Arsip Terpadu Layout dan Aktualisasi Spasial — BPS Kabupaten Sorong Selatan
        </p>
    </div>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Total Wilayah (Desa)</p>
            <p class="text-3xl font-bold text-indigo-600 mt-1">{{ $stats['total_wilayah'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Peta Wilkerstat Tersimpan</p>
            <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $stats['total_peta'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Data Master File Desa</p>
            <p class="text-3xl font-bold text-amber-600 mt-1">{{ $stats['total_mfd'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">SubSLS Sudah Ada Petanya</p>
            <p class="text-3xl font-bold text-rose-600 mt-1">{{ $stats['subsls_berpeta'] }}<span class="text-base font-medium text-gray-400"> / {{ $stats['total_subsls'] }}</span></p>
        </div>
    </div>

    {{-- Fitur utama --}}
    <h2 class="text-lg font-bold text-gray-800 mb-3">Fitur Utama</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <a href="{{ route('peta.index') }}" class="bg-white rounded-xl shadow p-5 hover:shadow-md transition">
            <div class="text-3xl mb-2">🗺️</div>
            <h3 class="font-semibold text-gray-800">Peta Wilkerstat</h3>
            <p class="text-sm text-gray-500 mt-1">{{ auth()->user()->isViewer() ? 'Lihat' : 'Lihat dan unduh' }} peta wilayah kerja statistik per wilayah.</p>
        </a>
        <a href="{{ route('mfd.index') }}" class="bg-white rounded-xl shadow p-5 hover:shadow-md transition">
            <div class="text-3xl mb-2">📄</div>
            <h3 class="font-semibold text-gray-800">Master File Desa</h3>
            <p class="text-sm text-gray-500 mt-1">Telusuri data Master File Desa dan Master SubSLS per tahun & semester.</p>
        </a>
        <a href="{{ route('profile.index') }}" class="bg-white rounded-xl shadow p-5 hover:shadow-md transition">
            <div class="text-3xl mb-2">👤</div>
            <h3 class="font-semibold text-gray-800">Profil Saya</h3>
            <p class="text-sm text-gray-500 mt-1">Lihat data kepegawaian, satuan kerja, dan wilayah tugas Anda.</p>
        </a>
    </div>

    {{-- Peta terbaru --}}
    <h2 class="text-lg font-bold text-gray-800 mb-3">Peta Terbaru Diunggah</h2>
    <div class="bg-white rounded-xl shadow divide-y">
        @forelse ($petaTerbaru as $peta)
            <div class="flex items-center justify-between px-5 py-3">
                <div>
                    <p class="font-medium text-gray-800">{{ $peta->wilayah->nama_wilayah }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $peta->nama_kegiatan ?? 'Umum' }} · Tahun {{ $peta->tahun }} Semester {{ $peta->semester }}
                        · diunggah oleh {{ $peta->uploader?->name ?? '-' }}
                    </p>
                </div>
                <span class="text-xs text-gray-400">{{ $peta->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <p class="px-5 py-6 text-center text-sm text-gray-400">Belum ada peta yang diunggah.</p>
        @endforelse
    </div>
@endsection
