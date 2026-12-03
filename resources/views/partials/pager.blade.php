@if ($paginator->hasPages())
<nav style="display:flex;gap:4px;align-items:center;flex-wrap:wrap">
  @if ($paginator->onFirstPage())<span class="btn sm" style="opacity:.4">‹</span>@else<a class="btn sm" href="{{ $paginator->previousPageUrl() }}">‹</a>@endif
  @foreach ($elements as $element)
    @if (is_string($element))<span class="small muted">…</span>@endif
    @if (is_array($element))
      @foreach ($element as $page => $url)
        @if ($page == $paginator->currentPage())<span class="btn sm pri">{{ $page }}</span>@else<a class="btn sm" href="{{ $url }}">{{ $page }}</a>@endif
      @endforeach
    @endif
  @endforeach
  @if ($paginator->hasMorePages())<a class="btn sm" href="{{ $paginator->nextPageUrl() }}">›</a>@else<span class="btn sm" style="opacity:.4">›</span>@endif
  <span class="small muted" style="margin-left:8px">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
</nav>
@endif
