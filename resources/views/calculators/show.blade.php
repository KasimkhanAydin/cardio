@extends('layouts.app', ['title' => $calc['name'], 'active' => 'calc', 'tab' => 'calc'])

@section('content')
<div class="container page" style="padding-top:20px">
    <nav class="crumbs" aria-label="Хлебные крошки">
        <ol><li><a href="{{ route('calculators.index') }}">Калькуляторы</a> /</li><li aria-current="page">{{ $calc['name'] }}</li></ol>
    </nav>

    <div class="calc-layout">
        <aside class="calc-nav">
            <nav aria-label="Шкалы">
                <p class="cap" style="margin-left:14px">Шкалы и калькуляторы</p>
                <ul>
                    @foreach ($calculators as $s => $c)
                        <li><a href="{{ route('calculators.show', $s) }}" @if ($s === $slug) aria-current="page" @endif><b>{{ $c['name'] }}</b><span>{{ $c['short'] }}{{ $c['ready'] ? '' : ' · скоро' }}</span></a></li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <div class="calc-main">
            <h1>{{ $calc['name'] }}</h1>
            <p class="intro">{{ $calc['description'] }}</p>

            @if ($calc['ready'])
                <div data-calc="{{ $slug }}" data-name="{{ $calc['name'] }}">
                    <div class="calc-body">
                        <form class="calc-form" aria-label="Параметры" onsubmit="return false">
                            @include('calculators.'.$slug)
                        </form>
                        <section class="card result-panel" aria-live="polite" aria-label="Результат">
                            <p class="cap" style="margin:0">Результат</p>
                            <p class="score"><b data-out="score">0</b><span data-out="unit"></span></p>
                            <span data-out="risk" class="badge badge-lg dot badge-ok"></span>
                            <p class="advice" data-out="advice"></p>
                            <p class="note" data-out="note"></p>
                            <div class="actions">
                                <button type="button" class="btn btn-sm" data-calc-copy><x-icon name="copy" :size="18" />Скопировать</button>
                                <button type="button" class="btn btn-sm" data-calc-reset><x-icon name="refresh" :size="18" />Сбросить</button>
                            </div>
                            <div class="links">
                                <a href="{{ route('search', ['q' => $slug === 'ckd-epi' ? 'почеч' : 'ФП']) }}">Связанные протоколы →</a>
                                <span class="faint">Источник шкалы: {{ $calc['source'] }}</span>
                            </div>
                        </section>
                    </div>
                </div>
            @else
                <div class="card empty-state" style="margin-top:24px">
                    <span class="ico"><x-icon name="calc" :size="26" /></span>
                    <div>
                        <h2>Калькулятор готовится</h2>
                        <p>Шкала {{ $calc['name'] }} появится после проверки формулы врачом. Источник: {{ $calc['source'] }}.</p>
                    </div>
                </div>
            @endif

            <p class="calc-warning">
                <x-icon name="info" />
                <span>Результат расчёта — подсказка для врача. Решение о лечении принимайте по действующему клиническому протоколу МЗ РК и с учётом состояния пациента.</span>
            </p>
        </div>
    </div>
</div>
@endsection
