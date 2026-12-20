{{-- The panel's own pager, IMS style. Replaces Laravel's Tailwind view, whose
     dark: classes follow the OS theme instead of the panel's and went black on black. --}}
@if ($paginator->hasPages())
    @php
        $zxFirst = max(1, $paginator->currentPage() - 2);
        $zxLast = min($paginator->lastPage(), $zxFirst + 4);
        $zxFirst = max(1, $zxLast - 4);
    @endphp
    <nav class="zx-pager" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="off">First</span><span class="off">Previous</span>
        @else
            <a href="{{ $paginator->url(1) }}">First</a>
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        @for ($zxP = $zxFirst; $zxP <= $zxLast; $zxP++)
            @if ($zxP === $paginator->currentPage())
                <span class="on" aria-current="page">{{ $zxP }}</span>
            @else
                <a href="{{ $paginator->url($zxP) }}">{{ $zxP }}</a>
            @endif
        @endfor

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            <a href="{{ $paginator->url($paginator->lastPage()) }}">Last</a>
        @else
            <span class="off">Next</span><span class="off">Last</span>
        @endif
    </nav>
@endif
