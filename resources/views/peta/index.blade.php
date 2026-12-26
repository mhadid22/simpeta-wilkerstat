@extends('layouts.app')
@section('title', 'Peta Wilkerstat')

@section('content')
<div x-data="{ modalOpen: false, modalSrc: '', modalTitle: '', modalPdf: false, uploadOpen: false }">

    {{-- Filter wilayah bertingkat + tombol aksi --}}
    <form method="GET" action="{{ route('peta.index') }}" autocomplete="off"
          x-data="filterWilayah" @change="pilih($event.target)" @pageshow.window="pulihkan($event)"
          class="bg-white rounded-xl shadow p-4 mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-3">
        @foreach ($filter->dropdown as $d)
            <label class="block min-w-0">
                <span class="block text-xs font-medium text-gray-500 mb-1">{{ $d['label'] }}</span>
                <select name="{{ $d['param'] }}" @disabled(! $d['aktif'])
                        class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none disabled:bg-gray-100 disabled:text-gray-400">
                    <option value="">{{ $loop->first ? 'Pilih '.$d['label'] : 'Semua '.$d['label'] }}</option>
                    @foreach ($d['opsi'] as $kode => $nama)
                        <option value="{{ $kode }}" @selected((string) $kode === $d['nilai'])>{{ trim("[{$kode}] {$nama}") }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </form>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <p class="text-sm text-gray-500">{{ $petaList ? $petaList->total().' peta' : '' }}</p>

        <div class="flex flex-wrap gap-2">
            @unless (auth()->user()->isViewer())
                <button type="button" @click="$dispatch('buka-batch')"
                        class="inline-flex items-center gap-1 bg-emerald-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-emerald-700">
                    ⬇️ Unduh Batch Peta
                </button>
            @endunless

            @if (auth()->user()->isAdministrator())
                <button type="button" @click="uploadOpen = true"
                        class="inline-flex items-center gap-1 bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-indigo-700">
                    ⬆️ Unggah Peta
                </button>
            @endif
        </div>
    </div>

    {{-- Grid box peta --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($petaList ?? [] as $peta)
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <button type="button" class="w-full block"
                        data-src="{{ $peta->url }}"
                        data-judul="{{ $peta->idsubsls }} {{ $peta->wilayah->nama_wilayah }} - {{ $peta->nama_kegiatan ?? 'Umum' }}"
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
                    <p class="font-mono text-xs text-gray-700">{{ $peta->idsubsls ?? 'Tanpa kode SubSLS' }}</p>
                    <p class="text-xs text-gray-500 mb-3">
                        {{ $peta->nama_kegiatan ?? 'Umum' }} · TW {{ $peta->tahun }}/{{ $peta->semester }}
                    </p>
                    <div class="flex justify-between items-center">
                        @unless (auth()->user()->isViewer())
                            <a href="{{ route('peta.download', $peta) }}"
                               class="text-xs bg-emerald-600 text-white px-3 py-1.5 rounded-lg hover:bg-emerald-700">
                                ⬇ Unduh
                            </a>
                        @endunless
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
                {{ $petaList ? 'Belum ada peta untuk wilayah ini.' : 'Pilih provinsi untuk menampilkan peta.' }}
            </div>
        @endforelse
    </div>

    {{ $petaList?->links('peta.partials.halaman') }}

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
                        <label class="block text-sm text-gray-600 mb-1">Nama Kegiatan</label>
                        <input type="text" name="nama_kegiatan" placeholder="contoh: SE2026"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Tahun</label>
                            <input type="number" name="tahun" value="{{ old('tahun', $periode?->tahun ?? date('Y')) }}" required
                                   class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Semester</label>
                            <select name="semester" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                @foreach (['1', '2'] as $smt)
                                    <option value="{{ $smt }}" @selected(old('semester', $periode?->semester) == $smt)>{{ $smt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">File Peta (JPG/PNG/PDF)</label>
                        <input type="file" name="file_peta" required accept=".jpg,.jpeg,.png,.pdf" class="w-full text-sm">
                        <p class="text-xs text-gray-500 mt-1">
                            Nama file harus diawali kode SubSLS 16 digit, contoh <code>9203140001000100_WSS.jpg</code>.
                            Peta dengan kode dan periode yang sama akan digantikan.
                        </p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="uploadOpen = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                        <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @unless (auth()->user()->isViewer())
        @include('peta.partials.batch')
    @endunless
</div>
@endsection

@push('scripts')
    @vite('resources/js/peta.js')
@endpush
