@extends('layouts.app', ['title' => $q !== '' ? 'Поиск: '.$q : 'Поиск', 'tab' => 'search'])

@php
    $activeFilterChips = collect();
    foreach ($filters['groups'] as $slug) {
        $g = $roots->firstWhere('slug', $slug);
        if ($g) $activeFilterChips->push(['label' => $g->short_name ?: $g->name, 'remove' => ['groups' => array_values(array_diff($filters['groups'], [$slug]))]]);
    }
    foreach ($filters['types'] as $type) {
        $activeFilterChips->push(['label' => \App\Enums\ProtocolType::from($type)->shortLabel(), 'remove' => ['types' => array_values(array_diff($filters['types'], [$type]))]]);
    }
    if ($filters['age']) $activeFilterChips->push(['label' => $filters['age'] === 'adult' ? 'Взрослые' : 'Дети', 'remove' => ['age' => null]]);
    if ($filters['year']) $activeFilterChips->push(['label' => $filters['year'] === 'older' ? 'Ранее '.((int) now()->year - 2) : $filters['year'], 'remove' => ['year' => null]]);
    if ($filters['active']) $activeFilterChips->push(['label' => 'Только действующие', 'remove' => ['active' => null]]);
    $base = request()->except('page');
@endphp

@section('content')
<div class="container page">
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ $q !== '' ? 'Поиск: «'.$q.'»' : 'Все протоколы' }}</h1>
            @if ($meaning['expansions'])
                <p class="page-lead">Включая расшифровку: {{ implode(', ', $meaning['expansions']) }}</p>
            @elseif ($meaning['icd'])
                <p class="page-lead">Включая протоколы с кодом МКБ-10 {{ $meaning['icd'] }}</p>
            @elseif ($q === '')
                <p class="page-lead">Введите болезнь, код МКБ-10 или сокращение — или выберите фильтры.</p>
            @elseif ($fullText)
                <p class="page-lead">Поиск по названиям и полному тексту протоколов, с учётом опечаток.</p>
            @endif
        </div>
        <nav class="tabs" aria-label="Тип документа">
            <a href="{{ route('search', array_merge($base, ['tab' => 'protocols'])) }}" @if ($tab === 'protocols') aria-current="page" @endif>Протоколы <span class="num">{{ $protocolTotal }}</span></a>
            <a href="{{ route('search', array_merge($base, ['tab' => 'npa'])) }}" @if ($tab === 'npa') aria-current="page" @endif>НПА <span class="num">{{ $actTotal }}</span></a>
        </nav>
    </div>

    {{-- Поле поиска на телефоне (на компьютере оно в шапке) --}}
    <form role="search" action="{{ route('search') }}" method="get" class="sf only-mobile" style="margin-bottom:16px;height:48px;background:var(--sf)">
        <x-icon name="search" />
        <label for="mq" class="sr-only">Поиск протокола</label>
        <input id="mq" name="q" type="search" value="{{ $q }}" placeholder="Болезнь, код МКБ или сокращение" autocomplete="off" data-suggest>
        @if ($tab === 'npa')<input type="hidden" name="tab" value="npa">@endif
    </form>

    @if ($tab === 'npa')
        @include('partials.acts-list', ['acts' => $acts, 'emptyQuery' => $q])
    @else
    <div class="with-filters">
        <div class="sheet-backdrop" aria-hidden="true"></div>
        <form id="filters" class="card filters" action="{{ route('search') }}" method="get" aria-label="Фильтры" data-autosubmit>
            <div class="sheet-head">
                <span>Фильтры</span>
                <button type="button" class="icon-btn" data-sheet-close aria-label="Закрыть фильтры"><x-icon name="x" /></button>
            </div>
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

            <div class="sw-row">
                <span id="sw-active">Только действующие</span>
                <input type="hidden" id="active-input" name="active" value="1" @unless ($filters['active']) disabled @endunless>
                <button type="button" class="switch" role="switch" aria-labelledby="sw-active" aria-checked="{{ $filters['active'] ? 'true' : 'false' }}" data-switch-for="active-input"></button>
            </div>

            <fieldset>
                <legend>Нозология</legend>
                @foreach ($roots as $g)
                    <label class="opt">
                        <input type="checkbox" name="groups[]" value="{{ $g->slug }}" @checked(in_array($g->slug, $filters['groups'], true))>
                        <span class="grow">{{ $g->short_name && mb_strlen($g->name) > 24 ? $g->short_name : $g->name }}</span>
                        <span class="n">{{ $groupCounts[$g->slug] ?? 0 }}</span>
                    </label>
                @endforeach
            </fieldset>

            <fieldset>
                <legend>Тип</legend>
                @foreach ($types as $type)
                    <label class="opt"><input type="checkbox" name="types[]" value="{{ $type->value }}" @checked(in_array($type->value, $filters['types'], true))>{{ $type->shortLabel() }}</label>
                @endforeach
            </fieldset>

            <fieldset>
                <legend>Возраст</legend>
                <label class="opt"><input type="radio" name="age" value="" @checked($filters['age'] === '')>Любой</label>
                <label class="opt"><input type="radio" name="age" value="adult" @checked($filters['age'] === 'adult')>Взрослые</label>
                <label class="opt"><input type="radio" name="age" value="child" @checked($filters['age'] === 'child')>Дети</label>
            </fieldset>

            <fieldset>
                <legend>Год утверждения</legend>
                <div class="years">
                    <label><input type="radio" name="year" value="" @checked($filters['year'] === '')><span class="chip chip-sm">Любой</span></label>
                    @foreach ($years as $y)
                        <label><input type="radio" name="year" value="{{ $y }}" @checked($filters['year'] === $y)><span class="chip chip-sm num">{{ $y }}</span></label>
                    @endforeach
                    <label><input type="radio" name="year" value="older" @checked($filters['year'] === 'older')><span class="chip chip-sm">Ранее</span></label>
                </div>
            </fieldset>

            <button type="submit" class="btn btn-primary apply">Показать {{ \App\Support\Plural::protocols($protocolTotal) }}</button>
        </form>

        <section class="results" aria-label="Результаты">
            <div class="results-bar">
                <div class="left">
                    <p class="found">Найдено: <span class="num">{{ $protocolTotal }}</span></p>
                    @foreach ($activeFilterChips as $chip)
                        <a class="chip chip-x" href="{{ route('search', array_merge($base, $chip['remove'])) }}" aria-label="Убрать фильтр {{ $chip['label'] }}">{{ $chip['label'] }}<x-icon name="x" :size="14" /></a>
                    @endforeach
                    <button type="button" class="btn btn-sm filters-toggle" data-sheet-open>Фильтры{{ $activeFilterChips->isNotEmpty() ? ' ('.$activeFilterChips->count().')' : '' }}</button>
                </div>
                <form action="{{ route('search') }}" method="get">
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        @if (is_array($value))
                            @foreach ($value as $v)<input type="hidden" name="{{ $key }}[]" value="{{ $v }}">@endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label>
                        <span class="only-desktop">Сортировка</span>
                        <select class="select" name="sort" data-autosubmit aria-label="Сортировка">
                            <option value="relevance" @selected($filters['sort'] === 'relevance')>По релевантности</option>
                            <option value="new" @selected($filters['sort'] === 'new')>Сначала новые</option>
                            <option value="title" @selected($filters['sort'] === 'title')>По названию</option>
                        </select>
                    </label>
                </form>
            </div>

            @forelse ($protocols as $protocol)
                @include('partials.protocol-card', ['protocol' => $protocol])
            @empty
                <div class="card empty-state">
                    <span class="ico"><x-icon name="search" :size="26" /></span>
                    <div>
                        <h2>{{ $q !== '' ? 'По запросу «'.$q.'» ничего не найдено' : 'По этим фильтрам ничего не найдено' }}</h2>
                        <p>Проверьте написание или попробуйте код МКБ-10 — например, I48.</p>
                    </div>
                    @if ($suggestions->isNotEmpty())
                        <div>
                            <p style="margin:0 0 10px;font-weight:600;color:var(--tx)">Возможно, вы искали…</p>
                            <div style="display:flex;flex-wrap:wrap;gap:8px">
                                @foreach ($suggestions as $s)
                                    <a class="chip" href="{{ route('protocols.show', $s) }}">{{ $s->title }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <ul>
                        <li>Сократите запрос до одного-двух слов</li>
                        @if ($activeFilterChips->isNotEmpty())<li>Снимите часть фильтров — сейчас выбрано: {{ $activeFilterChips->pluck('label')->implode(', ') }}</li>@endif
                        <li>Поищите в разделе <a href="{{ route('search', array_merge($base, ['tab' => 'npa'])) }}">НПА</a>, если нужен приказ или стандарт</li>
                    </ul>
                </div>
            @endforelse

            @include('partials.pager', ['paginator' => $protocols])
        </section>
    </div>
    @endif
</div>
@endsection
