@if ($paginator->hasPages())
    <nav class="pagination-nav" aria-label="Навигация по страницам">
        <ul class="pagination-list">
            @if ($paginator->onFirstPage())
                <li><span class="pagination-link pagination-link--disabled" aria-disabled="true">&laquo;</span></li>
            @else
                <li><a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Предыдущая страница">&laquo;</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pagination-link pagination-link--disabled">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="pagination-link pagination-link--active" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="pagination-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Следующая страница">&raquo;</a></li>
            @else
                <li><span class="pagination-link pagination-link--disabled" aria-disabled="true">&raquo;</span></li>
            @endif
        </ul>
    </nav>
@endif
