@if ($paginator->hasPages())
    <nav class="pages" aria-label="Halaman">
        @if ($paginator->onFirstPage())<span></span>@else<a class="button" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>{{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a class="button" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@else<span></span>@endif
    </nav>
@endif
