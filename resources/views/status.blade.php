<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — статус</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f6f7f9; color: #1d2430; }
        main { max-width: 760px; margin: 0 auto; padding: 32px 16px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        h2 { font-size: 17px; margin: 28px 0 10px; }
        p.lead { color: #5a6474; margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e3e6eb; border-radius: 8px; overflow: hidden; }
        td, th { padding: 10px 12px; border-bottom: 1px solid #eef0f3; text-align: left; font-size: 15px; vertical-align: top; }
        tr:last-child td { border-bottom: 0; }
        th { background: #fafbfc; font-weight: 600; font-size: 14px; color: #5a6474; }
        .ok { color: #1a7f4b; font-weight: 600; }
        .fail { color: #b42318; font-weight: 600; }
        .muted { color: #7a8494; }
        code { background: #eef0f3; padding: 1px 5px; border-radius: 4px; }
    </style>
</head>
<body>
<main>
    <h1>{{ config('app.name') }}</h1>
    <p class="lead">Техническая страница: состояние сервисов и справочников. <a href="{{ route('home') }}">На сайт →</a></p>

    <h2>Сервисы</h2>
    <table>
        @foreach ($checks as $name => $check)
            <tr>
                <td>{{ $name }}</td>
                <td class="{{ $check['ok'] ? 'ok' : 'fail' }}">{{ $check['ok'] ? 'OK' : 'Ошибка' }}</td>
                <td class="muted">{{ $check['value'] }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Справочники</h2>
    @if ($counts['ok'])
        <table>
            @foreach ($counts['value'] as $label => $value)
                <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
            @endforeach
        </table>
    @else
        <p class="fail">Не удалось прочитать базу: {{ $counts['value'] }}</p>
        <p class="muted">Скорее всего, не выполнены миграции: <code>make migrate</code> или <code>docker compose exec app php artisan migrate --seed</code></p>
    @endif

    @if ($sources['ok'] && $sources['value']->isNotEmpty())
        <h2>Источники</h2>
        <table>
            <tr><th>Сайт</th><th>Что собирает</th><th>Приоритет</th><th>Включён</th></tr>
            @foreach ($sources['value'] as $source)
                <tr>
                    <td><a href="{{ $source->base_url }}" target="_blank" rel="noopener">{{ $source->name }}</a></td>
                    <td>{{ $source->kind->label() }}</td>
                    <td>{{ $source->priority }}</td>
                    <td class="{{ $source->is_active ? 'ok' : 'muted' }}">{{ $source->is_active ? 'да' : 'нет (позже)' }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</main>
</body>
</html>
