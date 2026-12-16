@if ($paginator->hasPages())
    <nav class="ga-pagination__nav" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        @if ($paginator->onFirstPage())
            <span class="ga-page-link is-disabled" aria-disabled="true">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="ga-page-link" rel="prev" aria-label="Previous page">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="ga-page-link is-disabled">{{ $element }}</span>
            @elseif (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="ga-page-link is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="ga-page-link">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="ga-page-link" rel="next" aria-label="Next page">›</a>
        @else
            <span class="ga-page-link is-disabled" aria-disabled="true">›</span>
        @endif
    </nav>
@endif
