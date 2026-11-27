@if ($paginator->hasPages())
    <nav class="pager" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="btn btn--ghost btn--small is-disabled" aria-disabled="true">← Sebelumnya</span>
        @else
            <a class="btn btn--ghost btn--small" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Sebelumnya</a>
        @endif

        <span class="mono muted">HAL {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="btn btn--ghost btn--small" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya →</a>
        @else
            <span class="btn btn--ghost btn--small is-disabled" aria-disabled="true">Berikutnya →</span>
        @endif
    </nav>
@endif
