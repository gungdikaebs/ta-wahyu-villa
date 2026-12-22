@if ($paginator->hasPages())
    <nav aria-label="Halaman laporan" class="flex flex-wrap items-center justify-between gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:px-6">
        @if ($paginator->isNotEmpty())
            <p>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
        @endif
        <div class="flex flex-wrap gap-2">
            @if ($paginator->currentPage() > $paginator->lastPage())
                <a href="{{ $paginator->url(1) }}" class="villa-btn-secondary">Halaman pertama</a>
            @elseif ($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="villa-btn-secondary">Sebelumnya</a>
            @endif
            @if ($paginator->nextPageUrl())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="villa-btn-secondary">Berikutnya</a>
            @endif
        </div>
    </nav>
@endif
