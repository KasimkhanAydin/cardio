<div class="m-header">
    <header class="bar">
        <a href="{{ route('home') }}" class="logo" aria-label="КардиоКП — на главную">
            <span class="logo-mark"><x-icon name="logo" :size="17" /></span>
            <span class="logo-text">Кардио<b>КП</b></span>
        </a>
        <a href="{{ route('more') }}" class="icon-btn" aria-label="Открыть меню" style="width:48px;height:48px;color:var(--tx)">
            <x-icon name="menu" :size="24" />
        </a>
    </header>
</div>
