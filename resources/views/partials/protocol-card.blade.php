{{-- Карточка протокола в результатах поиска и в избранном. $protocol, $headingTag (h2|h3) --}}
@php $h = $headingTag ?? 'h2'; @endphp
<article class="card result hv">
    <div class="body">
        <div class="top">
            @include('partials.status-badge', ['status' => $protocol->status])
            <span>{{ $protocol->type->shortLabel() }}</span>
            @if ($protocol->is_demo)<span>· демо</span>@endif
        </div>
        <{{ $h }}><a href="{{ route('protocols.show', $protocol) }}">{{ $protocol->title }}</a></{{ $h }}>
        <p class="meta">
            @if ($protocol->icdCodes->isNotEmpty())<span>МКБ-10: <b class="num">{{ $protocol->icdLine() }}</b></span>@endif
            @if ($protocol->year)<span>Год: <b class="num">{{ $protocol->year }}</b></span>@endif
            @if ($protocol->currentVersion?->source)<span>Источник: {{ $protocol->currentVersion->source->name }}</span>@endif
        </p>
        @if ($protocol->search_snippet)
            <p class="snippet">{!! \App\Support\Highlight::html($protocol->search_snippet) !!}</p>
        @endif
        @if (! $protocol->isActive() && $protocol->supersededBy)
            <a class="newer" href="{{ route('protocols.show', $protocol->supersededBy) }}">есть новая версия{{ $protocol->supersededBy->year ? ' ('.$protocol->supersededBy->year.')' : '' }} →</a>
        @endif
    </div>
    <button type="button" class="icon-btn" data-fav="{{ $protocol->slug }}" aria-pressed="false" aria-label="В избранное" @isset($removable) data-fav-remove @endisset>
        <x-icon name="bookmark" />
    </button>
</article>
