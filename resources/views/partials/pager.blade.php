{{-- Постраничная навигация. $paginator --}}
@if ($paginator->hasPages())
    <nav class="pager" aria-label="Страницы результатов">
        @if (! $paginator->onFirstPage())
            <a class="chip chip-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Назад</a>
        @endif
        @php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
            $pages = collect([1, $last, $current - 1, $current, $current + 1])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
        @endphp
        @foreach ($pages as $i => $page)
            @if ($i > 0 && $page - $pages[$i - 1] > 1)<span class="gap">…</span>@endif
            <a class="chip chip-sm num" href="{{ $paginator->url($page) }}" @if ($page === $current) aria-current="page" @endif>{{ $page }}</a>
        @endforeach
        @if ($paginator->hasMorePages())
            <a class="chip chip-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Далее →</a>
        @endif
    </nav>
@endif
