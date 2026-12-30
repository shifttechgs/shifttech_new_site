{{-- Under a list: rows per page, and the pages. Styles: crm-list.css --}}
<div class="lds-foot">
    @include('crm.partials.per-page-selector', ['paginator' => $paginator])
    @if ($paginator->hasPages())
        <nav aria-label="Pages">
            @if ($paginator->previousPageUrl())<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
            <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            @if ($paginator->nextPageUrl())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@endif
        </nav>
    @endif
</div>
