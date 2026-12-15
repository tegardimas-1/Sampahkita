@if ($paginator->hasPages())
    @php
        $startPage = max(1, $paginator->currentPage() - 2);
        $endPage = min($paginator->lastPage(), $paginator->currentPage() + 2);
    @endphp
    <div class="pagination-wrap">
        <nav class="pagination-controls" aria-label="Navigasi halaman">
            <p class="pagination-summary">
                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
            </p>
            <div class="pagination-actions">
                @if ($paginator->onFirstPage())
                    <span class="pagination-disabled" aria-disabled="true">‹ Sebelumnya</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
                @endif

                @if ($startPage > 1)
                    <a href="{{ $paginator->url(1) }}" aria-label="Halaman 1">1</a>
                    @if ($startPage > 2)
                        <span class="pagination-ellipsis" aria-hidden="true">…</span>
                    @endif
                @endif

                @for ($page = $startPage; $page <= $endPage; $page++)
                    @if ($page === $paginator->currentPage())
                        <span class="pagination-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $paginator->url($page) }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endfor

                @if ($endPage < $paginator->lastPage())
                    @if ($endPage < $paginator->lastPage() - 1)
                        <span class="pagination-ellipsis" aria-hidden="true">…</span>
                    @endif
                    <a href="{{ $paginator->url($paginator->lastPage()) }}" aria-label="Halaman {{ $paginator->lastPage() }}">{{ $paginator->lastPage() }}</a>
                @endif

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">Selanjutnya ›</a>
                @else
                    <span class="pagination-disabled" aria-disabled="true">Selanjutnya ›</span>
                @endif
            </div>
        </nav>
    </div>
@endif
