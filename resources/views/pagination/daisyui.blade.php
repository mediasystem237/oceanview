@if ($paginator->hasPages())
    <div class="join">
        @if ($paginator->onFirstPage())
            <span class="join-item btn btn-sm btn-disabled" aria-disabled="true">«</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="join-item btn btn-sm">«</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="join-item btn btn-sm btn-disabled" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="join-item btn btn-sm btn-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="join-item btn btn-sm">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="join-item btn btn-sm">»</a>
        @else
            <span class="join-item btn btn-sm btn-disabled" aria-disabled="true">»</span>
        @endif
    </div>
@endif
