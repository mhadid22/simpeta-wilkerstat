{{--
    Pilih berkas dengan seret-dan-lepas (resources/js/pilih-berkas.js). Isi slot menjadi teks bantuan.
    Atribut lain masuk ke elemen terluar, contoh @berkas="..." untuk membaca daftar File yang dipilih.
--}}
@props(['id', 'name', 'label', 'accept', 'maksKb', 'multiple' => false, 'required' => true])
{{-- Dua elemen, supaya ekspresi di $attributes memakai data halaman dan bukan data komponen ini --}}
<div {{ $attributes }}>
<div x-data="pilihBerkas(@js(['multiple' => $multiple, 'accept' => $accept, 'maksKb' => $maksKb, 'wajib' => $required]))"
     @dragover.prevent="seret = true" @dragleave="if (! $root.contains($event.relatedTarget)) seret = false"
     @drop.prevent="seret = false; tambah($event.dataTransfer.files)" @kosongkan-berkas.window="isi([])">
    <span id="{{ $id }}-label" class="block text-sm text-teks-2 mb-1">{{ $label }}</span>

    <div class="relative">
        <input x-ref="input" id="{{ $id }}" type="file" name="{{ $name }}" accept="{{ $accept }}" @if ($multiple) multiple @endif
               aria-labelledby="{{ $id }}-label {{ $id }}-tombol" aria-describedby="{{ $id }}-bantuan"
               @change="tambah($el.files)" class="peer sr-only">

        <label for="{{ $id }}" @unless ($multiple) x-show="! daftar.length" @endunless
               :class="seret ? 'border-tautan bg-tautan/10' : 'hover:border-teks-2'"
               class="group flex flex-col items-center gap-2 w-full rounded-lg border-2 border-dashed px-4 py-5 text-center text-sm text-teks-2 cursor-pointer transition peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-tautan">
            <x-ikon.awan-unggah class="w-8 h-8" />
            <span>Seret berkas ke sini atau</span>
            <span id="{{ $id }}-tombol" class="inline-flex items-center gap-2 rounded-lg bg-aksen px-4 py-2 font-medium text-white group-hover:bg-aksen-kuat">
                <x-ikon.unggah /> Pilih Berkas
            </span>
        </label>

        @unless ($multiple)
            <template x-for="b in daftar" :key="b.id">
                <div class="flex items-center gap-3 rounded-lg border-2 p-3 text-sm peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-tautan"
                     :class="b.galat ? 'border-bahaya bg-bahaya-latar' : seret ? 'border-tautan bg-tautan/10' : 'border-sukses/50 bg-sukses-latar'">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-teks" :title="b.file.name" x-text="namaPendek(b.file.name)"></p>
                        <p class="text-xs" :class="b.galat ? 'text-bahaya' : 'text-teks-2'"
                           x-text="b.galat ? `${ukuranTeks(b.file.size)} · ${b.galat}` : ukuranTeks(b.file.size)"></p>
                    </div>
                    <label for="{{ $id }}" class="shrink-0 cursor-pointer rounded-lg border bg-permukaan px-3 py-1.5 text-teks hover:bg-permukaan-2">Ganti</label>
                    <button type="button" @click="hapus(b.id)" :aria-label="`Hapus ${b.file.name} dari pilihan`" title="Hapus dari pilihan"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-teks-2 hover:bg-permukaan-2 hover:text-teks">
                        <x-ikon.x />
                    </button>
                </div>
            </template>
        @endunless
    </div>

    @if ($multiple)
        <div x-show="daftar.length" x-cloak class="mt-2">
            <div class="flex items-center justify-between text-xs text-teks-2 mb-1">
                <span x-text="`${daftar.length} berkas, ${totalTeks}`"></span>
                <button type="button" @click="isi([]); $refs.input.focus()" class="text-tautan hover:underline">Kosongkan</button>
            </div>
            <ul class="max-h-48 overflow-y-auto rounded-lg border divide-y text-sm">
                <template x-for="b in daftar" :key="b.id">
                    <li class="flex items-center gap-2 py-1 pl-3 pr-1" :class="b.galat && 'bg-bahaya-latar'">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-teks" :title="b.file.name" x-text="namaPendek(b.file.name)"></p>
                            <p x-show="b.galat" class="text-xs text-bahaya" x-text="b.galat"></p>
                        </div>
                        <span class="shrink-0 text-xs text-teks-2" x-text="ukuranTeks(b.file.size)"></span>
                        <button type="button" @click="hapus(b.id)" :aria-label="`Hapus ${b.file.name} dari pilihan`" title="Hapus dari pilihan"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-teks-2 hover:bg-permukaan-2 hover:text-teks">
                            <x-ikon.x />
                        </button>
                    </li>
                </template>
            </ul>
        </div>
    @endif

    <p class="sr-only" aria-live="polite" x-text="pengumuman"></p>
    <div id="{{ $id }}-bantuan" class="mt-2 space-y-2 text-xs text-teks-2">{{ $slot }}</div>
</div>
</div>
