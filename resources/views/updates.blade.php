@extends('layouts.app', ['title' => 'Обновления', 'tab' => 'more'])

@php $tz = config('cardio.display_timezone'); @endphp

@section('content')
<div class="container page">
    <div class="upd-layout">
        <div class="upd-main">
            <h1 class="page-title">Обновления</h1>
            <p class="page-lead">Новые и изменённые протоколы и НПА за 30 дней. Источники проверяются ежедневно.</p>

            <div class="upd-filters">
                <div class="group" role="group" aria-label="Нозология">
                    <a class="chip chip-sm" href="{{ route('updates', ['kind' => $kind]) }}" @if (! $group) aria-pressed="true" @endif>Все нозологии</a>
                    @foreach ($roots as $r)
                        <a class="chip chip-sm" href="{{ route('updates', ['group' => $r->slug, 'kind' => $kind === 'npa' ? 'all' : $kind]) }}" @if ($group === $r->slug) aria-pressed="true" @endif>{{ $r->short_name ?: $r->name }}</a>
                    @endforeach
                </div>
                <div class="group" role="group" aria-label="Тип документа">
                    @foreach (['all' => 'Все', 'protocols' => 'Протоколы', 'npa' => 'НПА'] as $k => $label)
                        <a class="chip chip-sm" href="{{ route('updates', ['kind' => $k, 'group' => $k === 'npa' ? null : $group]) }}" @if ($kind === $k) aria-pressed="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            @forelse ($days as $date => $events)
                <section class="upd-day">
                    <h2>{{ \Illuminate\Support\Carbon::parse($date)->isoFormat('D MMMM YYYY, dddd') }}</h2>
                    <ol class="card">
                        @foreach ($events as $e)
                            <li>
                                <a class="upd-item" href="{{ $e['url'] }}">
                                    <span class="b">@include('partials.update-badge', ['badge' => $e['badge']])</span>
                                    <span class="txt">
                                        <span class="k">{{ $e['kind'] }}{{ $e['group'] ? ' · '.$e['group'] : '' }}</span>
                                        <span class="t">{{ $e['title'] }}</span>
                                        <span class="w">{{ $e['what'] }}</span>
                                    </span>
                                    <span class="time">{{ $e['date']->copy()->timezone($tz)->format('H:i') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @empty
                <div class="card empty-state" style="margin-top:20px">
                    <span class="ico"><x-icon name="clock" :size="26" /></span>
                    <div>
                        <h2>Изменений не было</h2>
                        <p>За последние 30 дней {{ $group ? 'по этой нозологии ' : '' }}новых и изменённых документов нет.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <aside class="upd-side">
            <section class="card card-pad" aria-labelledby="sub-h" style="margin-top:8px">
                <h2 id="sub-h" style="font-size:18px;font-weight:600;margin-bottom:8px">Подписки</h2>
                <p class="muted" style="margin:0 0 14px">Пришлём письмо, когда протокол обновится или утратит силу.</p>
                <button type="button" class="btn" data-soon="Подписки появятся вместе со входом на сайт"><x-icon name="bell" />Подписаться</button>
            </section>
        </aside>
    </div>
</div>
@endsection
