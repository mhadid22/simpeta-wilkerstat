{{-- Tombol tema (resources/js/tema.js). Tanpa Alpine karena halaman login tidak memuatnya. --}}
<div data-tema class="relative flex items-center text-teks-2">
    <button type="button" data-tema-ganti aria-label="Ganti ke mode gelap" aria-pressed="false"
            class="p-2 rounded-lg hover:bg-permukaan-2 hover:text-teks">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 dark:hidden"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 hidden dark:block"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
    </button>
    <details data-tema-menu class="relative">
        <summary aria-label="Pilihan tema" class="list-none [&::-webkit-details-marker]:hidden cursor-pointer p-1 rounded-lg hover:bg-permukaan-2 hover:text-teks">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="absolute right-0 top-full mt-2 w-40 bg-permukaan text-teks border rounded-lg shadow-lg py-1 z-50">
            @foreach (['terang' => 'Terang', 'gelap' => 'Gelap', 'sistem' => 'Ikuti sistem'] as $nilai => $label)
                <button type="button" data-tema-pilih="{{ $nilai }}" aria-pressed="false"
                        class="group flex w-full justify-between px-4 py-2 text-sm hover:bg-permukaan-2">
                    {{ $label }} <span aria-hidden="true" class="invisible group-aria-pressed:visible">✓</span>
                </button>
            @endforeach
        </div>
    </details>
</div>
