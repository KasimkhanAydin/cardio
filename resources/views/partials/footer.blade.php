<div class="site-footer">
    <footer class="bar">
        <div class="footer-about">
            <p style="font-size:15px;font-weight:500">Кардио<b>КП</b> — справочник клинических протоколов по кардиологии</p>
            <p class="small">Информация носит справочный характер и не заменяет официальный документ. Всегда сверяйтесь с первоисточником.</p>
        </div>
        <div class="footer-links">
            <nav aria-label="Информация о сайте">
                <a href="{{ route('sources') }}">Источники</a>
                <a href="{{ route('about') }}">О проекте</a>
                <a href="{{ route('disclaimer') }}">Дисклеймер</a>
                <a href="mailto:{{ config('cardio.feedback_email') }}?subject={{ rawurlencode('КардиоКП: ошибка') }}"><x-icon name="warning" :size="16" />Сообщить об ошибке</a>
            </nav>
            @include('partials.theme-switch')
        </div>
    </footer>
</div>
