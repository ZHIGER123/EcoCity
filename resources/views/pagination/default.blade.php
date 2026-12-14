{{-- Пагинация без JavaScript и без CSS-фреймворков (п. 3.1, 2.2). --}}
@if($paginator->hasPages())
    <nav class="pagination" aria-label="Постраничная навигация">
        @if($paginator->onFirstPage())
            <span class="pagination-link is-disabled" aria-disabled="true">←</span>
        @else
            <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">←</a>
        @endif

        @foreach($elements as $element)
            @if(is_string($element))
                <span class="pagination-link is-disabled">{{ $element }}</span>
            @else
                @if($element === $paginator->currentPage())
                    <span class="pagination-link is-current" aria-current="page">{{ $element }}</span>
                @else
                    <a class="pagination-link" href="{{ $paginator->url($element) }}">{{ $element }}</a>
                @endif
            @endif
        @endforeach

        @if($paginator->hasMorePages())
            <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">→</a>
        @else
            <span class="pagination-link is-disabled" aria-disabled="true">→</span>
        @endif
    </nav>
@endif
