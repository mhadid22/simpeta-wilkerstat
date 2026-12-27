@extends('layouts.app')
@section('title', 'Peta Wilkerstat')

@section('content')
<div x-data="{ modalOpen: false, modalSrc: '', modalTitle: '', modalPdf: false, hapus: null }">

    {{-- Filter wilayah bertingkat + tombol aksi --}}
    <form method="GET" action="{{ route('peta.index') }}" autocomplete="off"
          x-data="filterWilayah" @change="pilih($event.target)" @pageshow.window="pulihkan($event)"
          class="bg-permukaan rounded-xl shadow p-4 mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-3">
        @foreach ($filter->dropdown as $d)
            <label class="block min-w-0">
                <span class="block text-xs font-medium text-teks-2 mb-1">{{ $d['label'] }}</span>
                <select name="{{ $d['param'] }}" @disabled(! $d['aktif'])
                        class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none disabled:bg-permukaan-2 disabled:text-teks-2">
                    <option value="">{{ $loop->first ? 'Pilih '.$d['label'] : 'Semua '.$d['label'] }}</option>
                    @foreach ($d['opsi'] as $kode => $nama)
                        <option value="{{ $kode }}" @selected((string) $kode === $d['nilai'])>{{ trim("[{$kode}] {$nama}") }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </form>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3 text-sm text-teks-2">
            <label class="flex items-center gap-2">
                Periode
                <select id="filter-periode" autocomplete="off" class="border rounded-lg px-3 py-2 text-sm">
                    <option value="">Semua periode</option>
                    @foreach ($periodeOptions as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($nilai === $dipilih)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <p>{{ $petaList ? $petaList->total().' peta' : '' }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @unless (auth()->user()->isViewer())
                <button type="button" @click="$dispatch('buka-batch')"
                        class="inline-flex items-center gap-2 bg-hijau text-white rounded-lg px-4 py-2 text-sm hover:bg-hijau-kuat">
                    <x-ikon.unduh /> Unduh Batch Peta
                </button>
            @endunless

            @if (auth()->user()->isAdministrator())
                <button type="button" @click="$dispatch('buka-unggah-peta')"
                        class="inline-flex items-center gap-2 bg-aksen text-white rounded-lg px-4 py-2 text-sm hover:bg-aksen-kuat">
                    <x-ikon.unggah /> Unggah Peta
                </button>
            @endif
        </div>
    </div>

    {{-- Grid box peta --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($petaList ?? [] as $peta)
            <div class="bg-permukaan rounded-xl shadow overflow-hidden">
                <button type="button" class="w-full block"
                        data-src="{{ $peta->url }}"
                        data-judul="{{ $peta->idsubsls }} {{ $peta->wilayah->nama_wilayah }} · {{ $peta->periode }}"
                        data-pdf="{{ $peta->jenis_file === 'pdf' ? '1' : '' }}"
                        @click="modalSrc = $el.dataset.src; modalTitle = $el.dataset.judul; modalPdf = !!$el.dataset.pdf; modalOpen = true">
                    @if ($peta->jenis_file === 'pdf')
                        <span class="flex flex-col items-center justify-center w-full h-48 bg-bahaya-latar text-bahaya">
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
                    <p class="font-semibold text-teks text-sm">{{ $peta->wilayah->nama_wilayah }}</p>
                    <p class="font-mono text-xs text-teks">{{ $peta->idsubsls ?? 'Tanpa kode SubSLS' }}</p>
                    <p class="text-xs text-teks-2 mb-3">
                        {{ $peta->periode }}
                    </p>
                    <div class="flex justify-between items-center">
                        @unless (auth()->user()->isViewer())
                            <a href="{{ route('peta.download', $peta) }}"
                               class="inline-flex items-center gap-1.5 text-xs bg-hijau text-white px-3 py-1.5 rounded-lg hover:bg-hijau-kuat">
                                <x-ikon.unduh /> Unduh
                            </a>
                        @endunless
                        @if (auth()->user()->isAdministrator())
                            <button type="button" title="Hapus" aria-label="Hapus peta {{ $peta->idsubsls ?? $peta->nama_file }}"
                                    data-url="{{ route('peta.destroy', $peta) }}" data-kode="{{ $peta->idsubsls ?? $peta->nama_file }}"
                                    data-periode="{{ $peta->periode }}" @click="hapus = { ...$el.dataset }"
                                    class="ml-auto inline-flex items-center justify-center w-8 h-8 rounded-lg text-bahaya hover:bg-bahaya-latar focus-visible:bg-bahaya-latar focus-visible:outline-2 focus-visible:outline-bahaya">
                                <x-ikon.sampah class="w-5 h-5" />
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full text-center text-teks-2 py-16 bg-permukaan rounded-xl shadow">
                {{ $petaList ? 'Belum ada peta untuk wilayah ini'.($dipilih ? " pada periode {$periodeOptions[$dipilih]}" : '').'.' : 'Pilih provinsi untuk menampilkan peta.' }}
            </div>
        @endforelse
    </div>

    {{ $petaList?->links('peta.partials.halaman') }}

    {{-- Modal perbesar peta --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4"
         @click.self="modalOpen = false">
        <div class="bg-permukaan rounded-xl max-w-4xl w-full p-4">
            <div class="flex justify-between items-center mb-3">
                <h3 class="font-semibold text-teks" x-text="modalTitle"></h3>
                <button type="button" @click="modalOpen = false" aria-label="Tutup" title="Tutup" class="p-1 text-teks-2 hover:text-teks"><x-ikon.x class="w-5 h-5" /></button>
            </div>
            <template x-if="modalOpen && !modalPdf">
                <img :src="modalSrc" :alt="modalTitle" class="w-full max-h-[75vh] object-contain rounded-lg">
            </template>
            <template x-if="modalOpen && modalPdf">
                <iframe :src="modalSrc" :title="modalTitle" class="w-full h-[75vh] rounded-lg border"></iframe>
            </template>
        </div>
    </div>

    @if (auth()->user()->isAdministrator())
        {{-- Modal konfirmasi hapus --}}
        <template x-if="hapus">
            <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
                 @click.self="hapus = null" @keydown.escape.window="hapus = null">
                <form method="POST" :action="hapus.url" role="alertdialog" aria-modal="true" aria-labelledby="hapus-judul" aria-describedby="hapus-isi"
                      class="bg-permukaan rounded-xl max-w-md w-full p-6">
                    @csrf @method('DELETE')
                    <h3 id="hapus-judul" class="font-semibold text-teks mb-2">Hapus peta?</h3>
                    <p id="hapus-isi" class="text-sm text-teks-2 mb-6">
                        Peta <span class="font-mono text-teks" x-text="hapus.kode"></span> periode <span class="text-teks" x-text="hapus.periode"></span>
                        akan dihapus. Berkas peta dihapus permanen dan tidak bisa dikembalikan.
                    </p>
                    <div class="flex justify-end gap-2">
                        <button type="button" x-init="$nextTick(() => $el.focus())" @click="hapus = null" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm rounded-lg bg-red-700 text-white hover:bg-red-800">
                            <x-ikon.sampah /> Hapus
                        </button>
                    </div>
                </form>
            </div>
        </template>

        @include('peta.partials.unggah')
    @endif

    @unless (auth()->user()->isViewer())
        @include('peta.partials.batch')
    @endunless
</div>
@endsection

@push('scripts')
    @vite('resources/js/peta.js')
@endpush
