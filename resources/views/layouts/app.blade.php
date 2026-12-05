<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    <meta name="description" content="{{ $description ?? 'Актуальные клинические протоколы МЗ РК по кардиологии, нормативные акты и калькуляторы для врачей.' }}">
    <meta name="theme-color" content="#0B5C6B">
    <script>
        // Тема до отрисовки страницы, чтобы не было мигания: light | dark | system.
        (function () { try { var t = localStorage.getItem('theme'); if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t; } catch (e) {} })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <a href="#main" class="sr-only">Перейти к содержанию</a>

    @if ($siteHasDemo ?? false)
        <div class="demo-banner" role="note">
            <div class="container">
                <x-icon name="info" :size="18" />
                <span><b>Демо-данные.</b> Протоколы на сайте — примеры для проверки интерфейса, не настоящие документы. Не используйте их для лечения.</span>
            </div>
        </div>
    @endif

    @include('partials.header', ['active' => $active ?? null, 'headerSearch' => $headerSearch ?? true])
    @include('partials.header-mobile')

    <main id="main">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.tabbar', ['active' => $tab ?? null])

    <script>window.CARDIO_SUGGEST_URL = @json(route('search.suggest'));</script>
    <script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
