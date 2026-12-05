@extends('layouts.app', ['title' => 'Нормативные правовые акты', 'active' => 'npa', 'tab' => 'more'])

@php $base = request()->except('page'); @endphp

@section('content')
<div class="container page">
    <h1 class="page-title">Нормативные правовые акты</h1>
    <p class="page-lead" style="max-width:760px">Кодекс, приказы и стандарты МЗ РК, связанные с кардиологической помощью. Статусы — по данным <a href="https://adilet.zan.kz" target="_blank" rel="noopener">adilet.zan.kz</a>.</p>

    <form class="npa-tools" action="{{ route('npa.index') }}" method="get">
        <div class="sf">
            <x-icon name="search" />
            <label for="nq" class="sr-only">Поиск по названию или номеру</label>
            <input id="nq" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Название или номер акта">
        </div>
        @if ($filters['act_type'])<input type="hidden" name="act_type" value="{{ $filters['act_type'] }}">@endif
        <label>
            <span class="sr-only">Статус</span>
            <select class="select" name="status" data-autosubmit>
                <option value="active" @selected($filters['status'] === 'active')>Действующие</option>
                <option value="all" @selected($filters['status'] === 'all')>Все статусы</option>
                <option value="expired" @selected($filters['status'] === 'expired')>Утратившие силу</option>
            </select>
        </label>
        <button type="submit" class="btn">Найти</button>
    </form>

    <div class="npa-chips" role="group" aria-label="Вид акта">
        <a class="chip chip-sm" href="{{ route('npa.index', array_merge($base, ['act_type' => null])) }}" @if (! $filters['act_type']) aria-pressed="true" @endif>Все <span class="chip-count num">{{ $allCount }}</span></a>
        @foreach (\App\Enums\LegalActType::cases() as $type)
            @if (isset($typeCounts[$type->value]) || $filters['act_type'] === $type->value)
                <a class="chip chip-sm" href="{{ route('npa.index', array_merge($base, ['act_type' => $type->value])) }}" @if ($filters['act_type'] === $type->value) aria-pressed="true" @endif>{{ $type->label() }} <span class="chip-count num">{{ $typeCounts[$type->value] ?? 0 }}</span></a>
            @endif
        @endforeach
    </div>

    <p style="margin:16px 0 0;font-weight:600">Найдено: <span class="num">{{ $acts->total() }}</span></p>

    @include('partials.acts-list', ['acts' => $acts, 'emptyQuery' => $filters['q']])

    @if ($hiddenExpired > 0)
        <p class="muted" style="margin-top:16px">
            Скрыто {{ \App\Support\Plural::ru($hiddenExpired, ['акт, утративший', 'акта, утративших', 'актов, утративших']) }} силу.
            <a href="{{ route('npa.index', array_merge($base, ['status' => 'all'])) }}">Показать</a>
        </p>
    @endif
</div>
@endsection
