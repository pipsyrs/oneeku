@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="flex flex-wrap items-center justify-center gap-2">
        @if (! $paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" wire:click.prevent="previousPage" rel="prev" class="btn btn-quiet">Sebelumnya</a>
        @endif
        <span class="px-3">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" wire:click.prevent="nextPage" rel="next" class="btn btn-quiet">Berikutnya</a>
        @endif
    </nav>
@endif
