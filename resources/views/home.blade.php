@extends('layouts.app', ['headerSearch' => false, 'tab' => 'search'])

@section('content')
<section class="hero">
    <div class="inner">
        <p class="kicker">Клинические протоколы МЗ РК · кардиология</p>
        <h1>Найдите клинический протокол</h1>
        <form role="search" action="{{ route('search') }}" method="get" class="hero-search">
            <x-icon name="search" />
            <label for="q" class="sr-only">Поиск клинического протокола</label>
            <input id="q" name="q" type="search" placeholder="Болезнь, код МКБ или сокращение" autocomplete="off" data-suggest>
            <button type="submit" class="btn btn-primary">Найти</button>
        </form>
        <div class="quick">
            <span class="faint" style="font-size:14px;margin-right:4px">Часто ищут:</span>
            @foreach (['ФП' => 'Фибрилляция предсердий', 'ОКС' => 'Острый коронарный синдром', 'ХСН' => 'Хроническая сердечная недостаточность', 'АГ' => 'Артериальная гипертензия', 'ТЭЛА' => 'Тромбоэмболия лёгочной артерии'] as $abbr => $full)
                <a class="chip" href="{{ route('search', ['q' => $abbr]) }}" title="{{ $full }}">{{ $abbr }}</a>
            @endforeach
        </div>
        <p class="trust">
            <x-icon name="check-circle" :size="18" style="color:var(--ok)" />
            <span>Действующих протоколов: <b class="num">{{ $protocolCount }}</b></span>
            <span aria-hidden="true">·</span>
            <span>Последняя проверка источников:
                @if ($lastCheck)
                    {{ \Illuminate\Support\Carbon::parse($lastCheck)->timezone(config('cardio.display_timezone'))->isoFormat('D MMMM, HH:mm') }}
                @else
                    ещё не выполнялась
                @endif
            </span>
        </p>
    </div>
</section>

<div class="home-body">
    <section aria-labelledby="h-noz">
        <div class="sec-head">
            <h2 id="h-noz">Нозологии</h2>
            <a href="{{ route('catalog') }}">Весь каталог →</a>
        </div>
        <div class="tiles">
            @foreach ($tiles as $t)
                <a class="tile" href="{{ route('catalog', ['group' => $t['slug']]) }}#g-{{ $t['slug'] }}">
                    <span class="t">{{ $t['name'] }}</span>
                    @if ($t['hint'])<span class="c">{{ $t['hint'] }}</span>@endif
                    <span class="k">{{ \App\Support\Plural::protocols($t['count']) }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="split">
        <section class="card upd-card wide" aria-labelledby="h-upd">
            <div class="sec-head sec-head-sm">
                <h2 id="h-upd">Обновлено за 30 дней</h2>
                <a href="{{ route('updates') }}">Все обновления →</a>
            </div>
            <ul class="rows">
                @forelse ($updates as $u)
                    <li>
                        <a class="row" href="{{ $u['url'] }}">
                            <span class="b">@include('partials.update-badge', ['badge' => $u['badge']])</span>
                            <span class="t">{{ $u['title'] }}</span>
                            <span class="c">{{ $u['group'] }}</span>
                            <span class="c num">{{ $u['date']->timezone(config('cardio.display_timezone'))->format('d.m') }}</span>
                        </a>
                    </li>
                @empty
                    <li class="empty">За последние 30 дней изменений не было.</li>
                @endforelse
            </ul>
        </section>

        <section class="narrow" aria-labelledby="h-calc">
            <div class="sec-head sec-head-sm">
                <h2 id="h-calc">Быстрые калькуляторы</h2>
                <a href="{{ route('calculators.index') }}">Все шкалы →</a>
            </div>
            <div class="calc-grid">
                @foreach ($calculators as $slug => $c)
                    <a class="calc-tile" href="{{ route('calculators.show', $slug) }}">
                        <span class="n">{{ $c['name'] }}<x-icon name="chevron-right" :size="18" style="color:var(--ac)" /></span>
                        <span class="d">{{ $c['short'] }}</span>
                        @unless ($c['ready'])<span class="soon">Скоро</span>@endunless
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
