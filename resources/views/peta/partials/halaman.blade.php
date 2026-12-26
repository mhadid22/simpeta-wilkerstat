@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="flex flex-wrap justify-center gap-1 mt-6 text-sm">
        @if (! $paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3 py-1.5 rounded-lg border bg-white hover:bg-gray-50">Sebelumnya</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-3 py-1.5 text-gray-400">{{ $element }}</span>
            @else
                @foreach ($element as $nomor => $url)
                    @if ($nomor === $paginator->currentPage())
                        <span aria-current="page" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white">{{ $nomor }}</span>
                    @else
                        <a href="{{ $url }}" class="px-3 py-1.5 rounded-lg border bg-white hover:bg-gray-50">{{ $nomor }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3 py-1.5 rounded-lg border bg-white hover:bg-gray-50">Berikutnya</a>
        @endif
    </nav>
@endif
