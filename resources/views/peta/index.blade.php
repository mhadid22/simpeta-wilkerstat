@extends('layouts.app')
@section('title', 'Peta Wilkerstat')

@section('content')
<div x-data="{ modalOpen: false, modalSrc: '', modalTitle: '', modalPdf: false, uploadOpen: false }">

    {{-- Header: dropdown wilayah + tombol aksi --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <form method="GET" action="{{ route('peta.index') }}" class="flex items-center gap-2">
            <label class="text-sm font-medium text-gray-600">Wilayah:</label>
            <select name="wilayah_id" onchange="this.form.submit()"
                    class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none min-w-[220px]">
                @forelse ($wilayahOptions as $w)
                    <option value="{{ $w->id }}" @selected($wilayahId == $w->id)>{{ $w->nama_wilayah }}</option>
                @empty
                    <option value="">Belum ada wilayah/sampel tersedia</option>
                @endforelse
            </select>
        </form>

        <div class="flex gap-2">
            <button @click="modalOpen = false"
                    class="hidden md:inline-flex items-center gap-1 border rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                🗺️ Tampilan Peta
            </button>

            @if (auth()->user()->isAdministrator())
                <button @click="uploadOpen = true"
                        class="inline-flex items-center gap-1 bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-indigo-700">
                    ⬆️ Unggah Peta
                </button>
            @endif
        </div>
    </div>

    {{-- Grid box peta --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($petaList as $peta)
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <button type="button" class="w-full block"
                        data-src="{{ $peta->url }}"
                        data-judul="{{ $peta->wilayah->nama_wilayah }} - {{ $peta->nama_kegiatan ?? 'Umum' }}"
                        data-pdf="{{ $peta->jenis_file === 'pdf' ? '1' : '' }}"
                        @click="modalSrc = $el.dataset.src; modalTitle = $el.dataset.judul; modalPdf = !!$el.dataset.pdf; modalOpen = true">
                    @if ($peta->jenis_file === 'pdf')
                        <span class="flex flex-col items-center justify-center w-full h-48 bg-red-50 text-red-600">
                            <span class="text-3xl font-bold">PDF</span>
                            <span class="text-xs mt-1 px-4 max-w-full truncate">{{ $peta->nama_file }}</span>
                        </span>
                    @else
                        <img src="{{ $peta->thumb_url }}"
                             loading="lazy" decoding="async"
                             alt="{{ $peta->nama_file }}"
                             class="w-full h-48 object-cover hover:scale-105 transition duration-300">
                    @endif
                </button>
                <div class="p-4">
                    <p class="font-semibold text-gray-800 text-sm">{{ $peta->wilayah->nama_wilayah }}</p>
                    <p class="text-xs text-gray-500 mb-3">
                        {{ $peta->nama_kegiatan ?? 'Umum' }} · TW {{ $peta->tahun }}/{{ $peta->semester }}
                    </p>
                    <div class="flex justify-between items-center">
                        <a href="{{ route('peta.download', $peta) }}"
                           class="text-xs bg-emerald-600 text-white px-3 py-1.5 rounded-lg hover:bg-emerald-700">
                            ⬇ Unduh
                        </a>
                        @if (auth()->user()->isAdministrator())
                            <form method="POST" action="{{ route('peta.destroy', $peta) }}"
                                  onsubmit="return confirm('Hapus peta ini?')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-500 hover:underline">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full text-center text-gray-400 py-16 bg-white rounded-xl shadow">
                Belum ada peta untuk wilayah ini.
            </div>
        @endforelse
    </div>

    {{-- Modal perbesar peta --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4"
         @click.self="modalOpen = false">
        <div class="bg-white rounded-xl max-w-4xl w-full p-4">
            <div class="flex justify-between items-center mb-3">
                <h3 class="font-semibold text-gray-800" x-text="modalTitle"></h3>
                <button @click="modalOpen = false" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
            </div>
            <template x-if="modalOpen && !modalPdf">
                <img :src="modalSrc" :alt="modalTitle" class="w-full max-h-[75vh] object-contain rounded-lg">
            </template>
            <template x-if="modalOpen && modalPdf">
                <iframe :src="modalSrc" :title="modalTitle" class="w-full h-[75vh] rounded-lg border"></iframe>
            </template>
        </div>
    </div>

    {{-- Modal upload peta (admin) --}}
    @if (auth()->user()->isAdministrator())
        <div x-show="uploadOpen" x-cloak
             class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
             @click.self="uploadOpen = false">
            <div class="bg-white rounded-xl max-w-md w-full p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Unggah Peta Wilkerstat</h3>
                <form method="POST" action="{{ route('peta.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Wilayah</label>
                        <select name="wilayah_id" required class="w-full border rounded-lg px-3 py-2 text-sm">
                            @foreach ($wilayahOptions as $w)
                                <option value="{{ $w->id }}">{{ $w->nama_wilayah }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Nama Kegiatan</label>
                        <input type="text" name="nama_kegiatan" placeholder="contoh: SE2026"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Tahun</label>
                            <input type="number" name="tahun" value="{{ date('Y') }}" required
                                   class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Semester</label>
                            <select name="semester" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="1">1</option>
                                <option value="2">2</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">File Peta (JPG/PNG/PDF)</label>
                        <input type="file" name="file_peta" required class="w-full text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="uploadOpen = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                        <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
