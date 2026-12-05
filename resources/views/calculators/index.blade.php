@extends('layouts.app', ['title' => 'Калькуляторы и шкалы', 'active' => 'calc', 'tab' => 'calc'])

@section('content')
<div class="container page">
    <h1 class="page-title">Калькуляторы и шкалы</h1>
    <p class="page-lead">Расчёт помогает принять решение, но не заменяет действующий клинический протокол.</p>
    <div class="calc-cards">
        @foreach ($calculators as $slug => $c)
            <a class="calc-tile" href="{{ route('calculators.show', $slug) }}">
                <span class="n">{{ $c['name'] }}<x-icon name="chevron-right" :size="18" style="color:var(--ac)" /></span>
                <span class="d">{{ $c['description'] }}</span>
                @unless ($c['ready'])<span class="soon">Скоро</span>@endunless
            </a>
        @endforeach
    </div>
</div>
@endsection
