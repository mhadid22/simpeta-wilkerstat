@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="flex flex-wrap justify-center gap-1 mt-6 text-sm">
        @if (! $paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3 py-1.5 rounded-lg border bg-permukaan hover:bg-permukaan-2">Sebelumnya</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-3 py-1.5 text-teks-2">{{ $element }}</span>
            @else
                @foreach ($element as $nomor => $url)
                    @if ($nomor === $paginator->currentPage())
                        <span aria-current="page" class="px-3 py-1.5 rounded-lg bg-aksen text-white">{{ $nomor }}</span>
                    @else
                        <a href="{{ $url }}" class="px-3 py-1.5 rounded-lg border bg-permukaan hover:bg-permukaan-2">{{ $nomor }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3 py-1.5 rounded-lg border bg-permukaan hover:bg-permukaan-2">Berikutnya</a>
        @endif
    </nav>
@endif
