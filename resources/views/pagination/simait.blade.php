<div class="pagination-container">
    <div class="pagination-left">
        @if($paginator->total() > 0)
            <span>Menampilkan <strong>{{ $paginator->firstItem() }} - {{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> total data</span>
        @else
            <span>Menampilkan <strong>0</strong> data</span>
        @endif
        
        <div class="per-page-wrapper">
            <span>Tampilkan:</span>
            <select class="per-page-select" onchange="changePerPage(this.value)">
                @foreach([10, 30, 50, 100] as $size)
                    <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }}</option>
                @endforeach
            </select>
            <span>per halaman</span>
        </div>
    </div>

    @if ($paginator->hasPages())
        <div class="pagination-right">
            {{-- First & Previous --}}
            @if ($paginator->onFirstPage())
                <span class="page-pill disabled"><x-icon name="chevrons-left" :size="13" /> Awal</span>
                <span class="page-pill disabled"><x-icon name="chevron-left" :size="13" /> Sebelumnya</span>
            @else
                <a class="page-pill" href="{{ $paginator->url(1) }}"><x-icon name="chevrons-left" :size="13" /> Awal</a>
                <a class="page-pill" href="{{ $paginator->previousPageUrl() }}"><x-icon name="chevron-left" :size="13" /> Sebelumnya</a>
            @endif

            {{-- Numbered Pages --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-pill disabled">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-pill active">{{ $page }}</span>
                        @else
                            <a class="page-pill" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next & Last --}}
            @if ($paginator->hasMorePages())
                <a class="page-pill" href="{{ $paginator->nextPageUrl() }}">Berikutnya <x-icon name="chevron-right" :size="13" /></a>
                <a class="page-pill" href="{{ $paginator->url($paginator->lastPage()) }}">Akhir <x-icon name="chevrons-right" :size="13" /></a>
            @else
                <span class="page-pill disabled">Berikutnya <x-icon name="chevron-right" :size="13" /></span>
                <span class="page-pill disabled">Akhir <x-icon name="chevrons-right" :size="13" /></span>
            @endif
        </div>
    @endif
</div>

<script>
if (typeof changePerPage === 'undefined') {
    function changePerPage(val) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }
}
</script>
