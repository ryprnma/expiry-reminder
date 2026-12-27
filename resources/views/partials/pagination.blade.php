@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pages">
        @if ($paginator->onFirstPage())
            <span class="button small" aria-disabled="true">Previous</span>
        @else
            <a class="button small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        <span class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="button small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="button small" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
