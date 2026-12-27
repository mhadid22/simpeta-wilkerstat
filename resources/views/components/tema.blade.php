{{-- Tombol tema (resources/js/tema.js). Tanpa Alpine karena halaman login tidak memuatnya. --}}
<div data-tema class="relative flex items-center text-teks-2">
    <button type="button" data-tema-ganti aria-label="Ganti ke mode gelap" title="Ganti ke mode gelap" aria-pressed="false"
            class="p-2 rounded-lg hover:bg-permukaan-2 hover:text-teks">
        <x-ikon.bulan class="w-5 h-5 dark:hidden" />
        <x-ikon.matahari class="w-5 h-5 hidden dark:block" />
    </button>
    <details data-tema-menu class="relative">
        <summary aria-label="Pilihan tema" title="Pilihan tema" class="list-none [&::-webkit-details-marker]:hidden cursor-pointer p-1 rounded-lg hover:bg-permukaan-2 hover:text-teks">
            <x-ikon.panah-bawah />
        </summary>
        <div class="absolute right-0 top-full mt-2 w-44 bg-permukaan text-teks border rounded-lg shadow-lg py-1 z-50">
            @foreach (['terang' => ['Terang', 'matahari'], 'gelap' => ['Gelap', 'bulan'], 'sistem' => ['Ikuti sistem', 'monitor']] as $nilai => [$label, $ikon])
                <button type="button" data-tema-pilih="{{ $nilai }}" aria-pressed="false"
                        class="group flex w-full items-center gap-2 px-3 py-2 text-sm hover:bg-permukaan-2">
                    <x-dynamic-component :component="'ikon.'.$ikon" /> {{ $label }}
                    <x-ikon.centang class="ml-auto invisible group-aria-pressed:visible" />
                </button>
            @endforeach
        </div>
    </details>
</div>
