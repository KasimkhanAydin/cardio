<nav class="tabbar" aria-label="Нижняя навигация">
    <a href="{{ route('search') }}" @if ($active === 'search') aria-current="page" @endif><span><x-icon name="search" /></span>Поиск</a>
    <a href="{{ route('catalog') }}" @if ($active === 'catalog') aria-current="page" @endif><span><x-icon name="grid" /></span>Каталог</a>
    <a href="{{ route('calculators.index') }}" @if ($active === 'calc') aria-current="page" @endif><span><x-icon name="calc" /></span>Шкалы</a>
    <a href="{{ route('more') }}" @if ($active === 'more') aria-current="page" @endif><span><x-icon name="more" /></span>Ещё</a>
</nav>
