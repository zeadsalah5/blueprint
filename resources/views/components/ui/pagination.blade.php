{{--
    Pagination for the listings that get one from phase 05. It takes a
    LengthAwarePaginator and renders nothing for a single page, so a template
    can include it unconditionally.
--}}
@props([
    'paginator' => null,
])

@if ($paginator !== null && $paginator->hasPages())
    <nav class="pager" aria-label="{{ __('pagerLabel') }}">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true"><x-ui.icon name="chevL" size="sm" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('prev') }}">
                <x-ui.icon name="chevL" size="sm" />
            </a>
        @endif

        @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            @if ($page === $paginator->currentPage())
                <span class="is-current" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $url }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('next') }}">
                <x-ui.icon name="chevR" size="sm" />
            </a>
        @else
            <span aria-disabled="true"><x-ui.icon name="chevR" size="sm" /></span>
        @endif
    </nav>
@endif
