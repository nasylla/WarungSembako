@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="storefront-pagination">
        @if ($paginator->onFirstPage())
            <span class="storefront-pagination-control is-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></span>
        @else
            <a class="storefront-pagination-control" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="storefront-pagination-ellipsis" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="storefront-pagination-page is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="storefront-pagination-page" href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="storefront-pagination-control" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></a>
        @else
            <span class="storefront-pagination-control is-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></span>
        @endif
    </nav>
@endif
