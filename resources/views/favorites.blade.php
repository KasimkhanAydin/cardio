@extends('layouts.app', ['title' => 'Избранное', 'active' => 'fav', 'tab' => 'more'])

@section('content')
<div class="container page">
    <h1 class="page-title">Избранное</h1>
    <p class="page-lead">Сохранено: <span class="num" data-fav-count>0</span>. Список хранится в этом браузере — вход на сайт не нужен.</p>

    <div class="results" style="margin-top:20px" data-fav-list="{{ route('favorites.cards') }}" aria-live="polite"></div>

    <div class="card empty-state" data-fav-empty hidden style="margin-top:20px">
        <span class="ico"><x-icon name="bookmark" :size="26" /></span>
        <div>
            <h2>Здесь пока пусто</h2>
            <p>Нажмите «В избранное» на странице протокола, чтобы быстро открывать его отсюда — даже между пациентами.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('catalog') }}">Открыть каталог</a>
    </div>
</div>
@endsection
