<div class="site-header">
    <header class="bar">
        <a href="{{ route('home') }}" class="logo" aria-label="КардиоКП — на главную">
            <span class="logo-mark"><x-icon name="logo" :size="18" /></span>
            <span class="logo-text">Кардио<b>КП</b></span>
        </a>

        @if ($headerSearch)
            <form role="search" action="{{ route('search') }}" method="get" class="sf">
                <x-icon name="search" />
                <label for="hq" class="sr-only">Поиск протокола</label>
                <input id="hq" name="q" type="search" value="{{ request('q') }}" placeholder="Болезнь, код МКБ или сокращение" data-hotkey="/" autocomplete="off" data-suggest>
                <kbd class="kbd" aria-hidden="true">/</kbd>
            </form>
        @endif

        <nav class="main-nav" aria-label="Основное меню">
            <a href="{{ route('catalog') }}" @if ($active === 'catalog') aria-current="page" @endif>Каталог</a>
            <a href="{{ route('npa.index') }}" @if ($active === 'npa') aria-current="page" @endif>НПА</a>
            <a href="{{ route('calculators.index') }}" @if ($active === 'calc') aria-current="page" @endif>Калькуляторы</a>
        </nav>

        <div class="hdr-tools">
            <a href="{{ route('favorites') }}" class="icon-btn" aria-label="Избранное" title="Избранное" @if ($active === 'fav') aria-current="page" @endif>
                <x-icon name="bookmark" />
            </a>
            <button type="button" class="btn btn-login" data-soon="Вход и синхронизация избранного появятся позже">
                <x-icon name="user" :size="18" />Войти
            </button>
            <div class="seg" role="group" aria-label="Язык интерфейса">
                <button type="button" aria-pressed="true">RU</button>
                <button type="button" aria-pressed="false" data-soon="Казахская версия интерфейса появится позже">KZ</button>
            </div>
        </div>
    </header>
</div>
