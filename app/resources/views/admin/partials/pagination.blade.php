{{-- Plain pagination for the admin (the framework default expects Tailwind). Optional: prevLabel / nextLabel. --}}
@php $prevLabel = $prevLabel ?? 'Newer'; $nextLabel = $nextLabel ?? 'Older'; @endphp
@if ($paginator->hasPages())
<nav class="pager" aria-label="Pages">
    @if ($paginator->onFirstPage())<span class="agui-btn agui-btn-sm is-disabled">&larr; {{ $prevLabel }}</span>
    @else<a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ $paginator->previousPageUrl() }}">&larr; {{ $prevLabel }}</a>@endif
    <span class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} &middot; {{ $paginator->total() }} total</span>
    @if ($paginator->hasMorePages())<a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ $paginator->nextPageUrl() }}">{{ $nextLabel }} &rarr;</a>
    @else<span class="agui-btn agui-btn-sm is-disabled">{{ $nextLabel }} &rarr;</span>@endif
</nav>
@endif
