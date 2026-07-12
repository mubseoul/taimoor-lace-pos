@if ($paginator->hasPages())
<div class="card-foot list-pagination">
  <span class="list-page-info">
    Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
  </span>
  <div class="page-btns">
    @if ($paginator->onFirstPage())
      <span class="page-btn disabled" aria-hidden="true">‹</span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" class="page-btn" aria-label="Previous page">‹</a>
    @endif

    @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
      @if ($page == $paginator->currentPage())
        <span class="page-btn page-btn-num active" aria-current="page">{{ $page }}</span>
      @else
        <a href="{{ $url }}" class="page-btn page-btn-num" aria-label="Page {{ $page }}">{{ $page }}</a>
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" class="page-btn" aria-label="Next page">›</a>
    @else
      <span class="page-btn disabled" aria-hidden="true">›</span>
    @endif
  </div>
</div>
@endif
