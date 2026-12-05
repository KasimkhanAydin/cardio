@extends('layouts.app', ['title' => 'Каталог протоколов', 'active' => 'catalog', 'tab' => 'catalog'])

@section('content')
<div class="container page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Каталог протоколов</h1>
            <p class="page-lead">{{ \App\Support\Plural::protocols($total) }} {{ $activeOnly ? 'действующих' : 'всего' }} · по нозологиям</p>
        </div>
        <form action="{{ route('catalog') }}" method="get" class="sw-row" style="display:flex;align-items:center;gap:12px;font-weight:600">
            <span id="cat-active">Только действующие</span>
            <input type="hidden" name="active" value="{{ $activeOnly ? '0' : '1' }}">
            <button type="submit" class="switch" role="switch" aria-labelledby="cat-active" aria-checked="{{ $activeOnly ? 'true' : 'false' }}"></button>
        </form>
    </div>

    <div class="cat-layout">
        <nav class="card cat-nav" aria-label="Нозологии">
            <ul>
                @foreach ($groups as $g)
                    <li><a href="#g-{{ $g['group']->slug }}"><span>{{ $g['group']->name }}</span><span>{{ $g['count'] }}</span></a></li>
                @endforeach
            </ul>
        </nav>

        <div class="cat-list">
            @foreach ($groups as $i => $g)
                @php
                    $isOpen = $open ? $open === $g['group']->slug : $i === 0;
                    $hint = \App\Support\IcdLabel::forPrefixes($g['group']->icd_prefixes ?? []);
                @endphp
                <details class="card cat-group" id="g-{{ $g['group']->slug }}" @if ($isOpen) open @endif>
                    <summary>
                        <span class="name">
                            <b>{{ $g['group']->name }}</b>
                            <span>{{ $hint ?: $g['group']->description }}{{ $hint && $g['subs']->count() > 1 ? ' · '.\App\Support\Plural::ru($g['subs']->count(), ['подгруппа', 'подгруппы', 'подгрупп']) : '' }}</span>
                        </span>
                        <span class="k">{{ \App\Support\Plural::protocols($g['count']) }}</span>
                        <x-icon name="chevron-down" class="chev" />
                    </summary>
                    @if ($g['subs']->isEmpty())
                        <p class="cat-empty">Протоколов в этой группе пока нет.</p>
                    @else
                        <div class="subs">
                            @foreach ($g['subs'] as $sub)
                                <div class="cat-sub">
                                    <h3>{{ $sub['group']?->name ?? 'Общие протоколы группы' }}<span class="num">{{ $sub['protocols']->count() }}</span></h3>
                                    <ul>
                                        @foreach ($sub['protocols'] as $p)
                                            <li>
                                                <a href="{{ route('protocols.show', $p) }}">
                                                    <span>{{ $p->title }}<br><span class="sub">{{ $p->type->shortLabel() }}{{ $p->year ? ' · '.$p->year : '' }}</span></span>
                                                    @include('partials.status-badge', ['status' => $p->status])
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </details>
            @endforeach
        </div>
    </div>
</div>
@endsection
