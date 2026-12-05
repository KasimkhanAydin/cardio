@extends('layouts.app', ['title' => 'Ещё', 'tab' => 'more'])

@section('content')
<div class="container page">
    <h1 class="page-title">Ещё</h1>

    <nav class="card more-list" aria-label="Разделы">
        <a href="{{ route('favorites') }}"><x-icon name="bookmark" /><span class="grow">Избранное</span><x-icon name="chevron-right" class="chev" /></a>
        <a href="{{ route('npa.index') }}"><x-icon name="scale" /><span class="grow">Нормативные правовые акты</span><x-icon name="chevron-right" class="chev" /></a>
        <a href="{{ route('updates') }}"><x-icon name="clock" /><span class="grow">Обновления</span><x-icon name="chevron-right" class="chev" /></a>
        <a href="{{ route('sources') }}"><x-icon name="database" /><span class="grow">Источники</span><x-icon name="chevron-right" class="chev" /></a>
        <a href="{{ route('about') }}"><x-icon name="info" /><span class="grow">О проекте</span><x-icon name="chevron-right" class="chev" /></a>
        <a href="{{ route('disclaimer') }}"><x-icon name="warning" /><span class="grow">Дисклеймер</span><x-icon name="chevron-right" class="chev" /></a>
    </nav>

    <section class="card settings" aria-labelledby="set-h">
        <h2 id="set-h" style="font-size:18px;font-weight:600">Настройки</h2>
        <div>
            <p id="lang-l">Язык интерфейса</p>
            <div class="seg" role="group" aria-labelledby="lang-l">
                <button type="button" aria-pressed="true">Русский</button>
                <button type="button" aria-pressed="false" data-soon="Казахская версия интерфейса появится позже">Қазақша</button>
            </div>
        </div>
        <div>
            <p id="th-l">Тема</p>
            @include('partials.theme-switch')
        </div>
    </section>
</div>
@endsection
