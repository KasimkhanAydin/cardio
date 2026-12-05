@extends('layouts.app', ['title' => $protocol->title.($protocol->year ? ' ('.$protocol->year.')' : '')])

@php
    $tz = config('cardio.display_timezone');
    $source = $version?->source;
    $isPdf = $version && str_contains((string) $version->mime_type, 'pdf');
@endphp

@section('content')
<div class="container page" style="padding-top:20px">
    <nav class="crumbs" aria-label="Хлебные крошки">
        <ol>
            <li><a href="{{ route('home') }}">Главная</a> /</li>
            <li><a href="{{ route('catalog') }}">Каталог</a> /</li>
            @if ($root)
                <li><a href="{{ route('catalog', ['group' => $root->slug]) }}#g-{{ $root->slug }}">{{ $root->short_name ?: $root->name }}</a> /</li>
            @endif
            <li aria-current="page">{{ $protocol->title }}</li>
        </ol>
    </nav>

    @if (! $protocol->isActive())
        <div class="alert-old" role="alert">
            <x-icon name="warning" />
            <p>
                <b>Это {{ $protocol->status->value === 'outdated' ? 'устаревшая' : 'неподтверждённая' }} версия протокола{{ $protocol->year ? ' ('.$protocol->year.')' : '' }}.</b>
                @if ($protocol->supersededBy)
                    Действует редакция {{ $protocol->supersededBy->year }} года.
                @elseif ($protocol->status->value === 'missing_in_source')
                    Документ пропал из источников — проверьте, не отменён ли он.
                @endif
            </p>
            @if ($protocol->supersededBy)
                <a class="btn" href="{{ route('protocols.show', $protocol->supersededBy) }}">Открыть действующую версию</a>
            @endif
        </div>
    @endif

    <header class="card proto-head">
        <div class="facts">
            @include('partials.status-badge', ['status' => $protocol->status, 'class' => 'badge-lg'])
            <span>Протокол № {{ $protocol->okk_number ?: '…' }}</span>
            @if ($protocol->year)<span aria-hidden="true">·</span><span class="num">{{ $protocol->year }}</span>@endif
            <span aria-hidden="true">·</span><span>{{ $protocol->age_group->label() }}</span>
            <span aria-hidden="true">·</span><span>{{ $protocol->type->shortLabel() }}</span>
        </div>
        <h1>{{ $protocol->title }}</h1>
        @if ($protocol->icdCodes->isNotEmpty())
            <div class="codes">
                <span class="faint" style="font-size:14px;margin-right:4px">МКБ-10:</span>
                @foreach ($protocol->icdCodes->sortBy('code') as $code)
                    <a class="code-chip" href="{{ route('search', ['q' => $code->code]) }}" title="{{ $code->title }}" style="color:var(--tx);text-decoration:none">{{ $code->code }}</a>
                @endforeach
            </div>
        @endif
        <p class="src">
            <x-icon name="check-circle" />
            @if ($source)
                Источник: <a href="{{ $version->source_page_url ?: $source->base_url }}" target="_blank" rel="noopener">{{ $source->name }}</a>
            @else
                Источник не указан
            @endif
            @if ($protocol->last_checked_at)
                · Проверено {{ $protocol->last_checked_at->timezone($tz)->format('d.m.Y') }}
            @endif
        </p>
        <div class="proto-actions">
            @if ($version)
                <a class="btn btn-primary" href="{{ $version->source_url }}" target="_blank" rel="noopener">
                    <x-icon name="file" />{{ $isPdf ? 'Открыть PDF' : 'Открыть в источнике' }}
                </a>
                @if ($isPdf)
                    <a class="btn" href="{{ $version->source_url }}" download><x-icon name="download" />Скачать</a>
                @endif
            @endif
            <button type="button" class="btn" data-fav="{{ $protocol->slug }}" aria-pressed="false"><x-icon name="bookmark" /><span data-fav-label>В избранное</span></button>
            <button type="button" class="btn" data-soon="Подписка на обновления появится вместе со входом на сайт"><x-icon name="bell" />Подписаться на обновления</button>
        </div>
    </header>

    <div class="proto-layout">
        @if (count($sections) > 1)
            <aside class="toc">
                <nav aria-label="Содержание протокола">
                    <p class="cap" style="margin-left:12px">Содержание</p>
                    <ol>
                        @foreach ($sections as $i => $s)
                            <li><a href="#{{ $s['id'] }}" @class(['is-current' => $i === 0])><span class="n">{{ $s['number'] }}</span>{{ $s['title'] }}</a></li>
                        @endforeach
                    </ol>
                    <div class="extra">
                        @if ($calculators)<a href="#calc">Калькуляторы</a>@endif
                        <a href="#npa">Связанные НПА</a>
                        <a href="#hist">История версий</a>
                    </div>
                </nav>
            </aside>
            <div class="toc-select" style="flex-basis:100%">
                <label class="sr-only" for="toc-select">Содержание</label>
                <select id="toc-select" class="select" data-toc-select>
                    @foreach ($sections as $s)
                        <option value="{{ $s['id'] }}">Содержание: {{ $s['title'] }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <article class="art">
            @forelse ($sections as $s)
                <section id="{{ $s['id'] }}">
                    <h2>{{ count($sections) > 1 ? $s['number'].'. ' : '' }}{{ $s['title'] }}</h2>
                    @foreach ($s['blocks'] as $b)
                        @if ($b['type'] === 'p')
                            <p>{{ $b['text'] }}</p>
                        @elseif ($b['type'] === 'h3')
                            <h3>{{ $b['text'] }}</h3>
                        @elseif ($b['type'] === 'ul')
                            <ul>@foreach ($b['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                        @endif
                    @endforeach
                </section>
            @empty
                <div class="no-text">
                    Текст протокола ещё не извлечён из документа. Откройте его в источнике кнопкой выше.
                </div>
            @endforelse
        </article>
    </div>

    <div class="related">
        @if ($calculators)
            <section id="calc" class="card card-pad" aria-labelledby="rc">
                <h2 id="rc">Связанные калькуляторы</h2>
                <div class="stack-8">
                    @foreach ($calculators as $slug => $c)
                        <a class="rel-link" href="{{ route('calculators.show', $slug) }}"><span><b>{{ $c['name'] }}</b><br><span class="d">{{ $c['short'] }}</span></span><span style="color:var(--ac)">→</span></a>
                    @endforeach
                </div>
            </section>
        @endif

        <section id="npa" class="card card-pad" aria-labelledby="rn">
            <h2 id="rn">Связанные НПА</h2>
            <div class="stack-14">
                @forelse ($protocol->legalActs as $act)
                    <a class="npa-link" href="{{ $act->source_url }}" target="_blank" rel="noopener">
                        <span class="t">{{ $act->title }}</span>
                        <span class="m">{{ $act->act_type->label() }} № {{ $act->number ?: '…' }} · <span style="color:{{ $act->status->value === 'active' ? 'var(--ok)' : 'var(--off)' }};font-weight:600">{{ $act->status->label() }}</span></span>
                    </a>
                @empty
                    <p class="muted" style="margin:0">Связанные акты пока не указаны. <a href="{{ route('npa.index') }}">Все НПА →</a></p>
                @endforelse
            </div>
        </section>

        <section id="hist" class="card card-pad" aria-labelledby="rh">
            <h2 id="rh">История версий</h2>
            <ol class="history">
                @foreach ($history as $h)
                    <li>
                        <b class="y">{{ $h['year'] ?? '—' }}</b>
                        <span class="t">
                            @if ($h['url'])
                                <a href="{{ $h['url'] }}" style="color:var(--tx)">{{ $h['title'] }}</a>
                            @else
                                {{ $h['title'] }}
                            @endif
                        </span>
                        @include('partials.status-badge', ['status' => $h['protocol']->status])
                    </li>
                @endforeach
            </ol>
            @if ($protocol->versionsLatestFirst->isNotEmpty())
                <p class="found-in">
                    Найден в источниках:
                    {{ $protocol->versionsLatestFirst->map(fn ($v) => $v->source->name.' ('.$v->fetched_at->timezone($tz)->format('d.m.Y').')')->unique()->implode(', ') }}
                </p>
            @endif
        </section>
    </div>
</div>
@endsection
