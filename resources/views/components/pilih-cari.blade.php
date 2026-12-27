{{--
    Dropdown dengan pencarian (resources/js/pilih-cari.js). $opsi berisi nilai => label.
    Nilainya dikirim lewat input tersembunyi bernama $name dan bisa dihubungkan dengan x-model.
--}}
@props(['id', 'name', 'label', 'opsi', 'nilai' => null, 'kosong' => 'Tidak ditemukan'])
<div x-data="pilihCari(@js(['opsi' => collect($opsi)->map(fn ($l, $n) => [(string) $n, (string) $l])->values(), 'nilai' => (string) $nilai]))"
     x-modelable="nilai" {{ $attributes }}>
    <label for="{{ $id }}" class="block text-sm text-teks-2 mb-1">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" :value="nilai">
    <div class="relative">
        <input x-ref="isian" id="{{ $id }}" type="text" role="combobox" autocomplete="off" spellcheck="false" placeholder="Cari…"
               aria-autocomplete="list" aria-controls="{{ $id }}-daftar" :aria-expanded="terbuka" :aria-activedescendant="idAktif"
               x-model="teks" @click="buka()" @input="ketik()" @blur="tutup()"
               @keydown.down.prevent="geser(1)" @keydown.up.prevent="geser(-1)"
               @keydown.enter="if (terbuka) { $event.preventDefault(); pilih() }"
               @keydown.escape="if (terbuka) { $event.stopPropagation(); tutup() }"
               class="w-full border rounded-lg pl-3 pr-9 py-2 text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none">
        <x-ikon.panah-bawah class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-teks-2" />
    </div>
    {{-- mousedown dicegah supaya fokus tetap di kolom pencarian --}}
    <ul id="{{ $id }}-daftar" role="listbox" aria-label="{{ $label }}" x-show="terbuka" x-cloak :style="posisi" @mousedown.prevent
        class="fixed z-60 overflow-y-auto rounded-lg border bg-permukaan py-1 text-sm text-teks shadow-lg">
        <template x-for="([n, l], i) in tersaring" :key="n">
            <li :id="idOpsi(i)" role="option" :aria-selected="n === String(nilai)" @click="pilih(i)" @mousemove="aktif = i"
                :class="{ 'bg-permukaan-2': i === aktif, 'font-semibold text-tautan': n === String(nilai) }"
                class="flex cursor-pointer items-center justify-between px-3 py-2">
                <span x-text="l"></span>
                <x-ikon.centang x-show="n === String(nilai)" />
            </li>
        </template>
        <li x-show="! tersaring.length" role="presentation" class="px-3 py-2 text-teks-2">{{ $kosong }}</li>
    </ul>
    <p class="sr-only" aria-live="polite" x-text="terbuka && ! tersaring.length ? @js($kosong) : ''"></p>
</div>
