<?php

return [

    /*
    | Часовой пояс для показа дат на сайте. В базе даты хранятся в UTC.
    */
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Almaty'),

    /*
    | Коды МКБ-10, которые считаются кардиологическими.
    | Используется, чтобы отбирать протоколы из общих каталогов (например, emdel.kz).
    | Формат: [первый код, последний код] включительно, по трёхзначной рубрике.
    */
    'cardiology_icd_ranges' => [
        ['I00', 'I59'], // ревматизм, АГ, ИБС, лёгочное сердце, другие болезни сердца
        ['I70', 'I79'], // болезни артерий, в т.ч. аорты
        ['I95', 'I99'], // другие болезни системы кровообращения
        ['Q20', 'Q28'], // врождённые аномалии системы кровообращения
        ['R00', 'R01'], // нарушения сердцебиения, шумы
        ['Z95', 'Z95'], // наличие сердечных имплантатов
    ],


    /*
    | Meilisearch — для проверки на странице статуса. На этапе 3 поиск подключится через Laravel Scout.
    */
    'meilisearch' => [
        // false — поиск только по базе данных (так работают тесты).
        'enabled' => (bool) env('MEILISEARCH_ENABLED', true),
        'host' => env('MEILISEARCH_HOST', 'http://meilisearch:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index' => env('MEILISEARCH_INDEX', 'protocols'),
        'timeout' => (int) env('MEILISEARCH_TIMEOUT', 5),
    ],

    /*
    | Куда писать о найденных ошибках (ссылка «Сообщить об ошибке» в подвале).
    */
    'feedback_email' => env('CARDIO_FEEDBACK_EMAIL', 'feedback@example.kz'),

    /*
    | Сборщики: ключ sources.driver → класс драйвера.
    */
    'drivers' => [
        'kazcts' => App\Scraping\Drivers\KazctsDriver::class,
        'endovascular' => App\Scraping\Drivers\EndovascularDriver::class,
        'emdel' => App\Scraping\Drivers\EmdelDriver::class,
    ],

    'scrape' => [
        // Во сколько каждый день проверять источники (по времени APP_DISPLAY_TIMEZONE).
        'daily_at' => env('CARDIO_SCRAPE_AT', '03:00'),
        // Пауза между запросами к одному сайту, мс — чтобы не нагружать чужие серверы.
        'delay_ms' => (int) env('CARDIO_SCRAPE_DELAY_MS', 700),
        'timeout' => (int) env('CARDIO_SCRAPE_TIMEOUT', 60),
        'user_agent' => env('CARDIO_SCRAPE_USER_AGENT', 'KardioKP/1.0 (+справочник клинических протоколов)'),
        // Распознавание сканов PDF (tesseract). Около 3 секунд на страницу.
        'ocr' => (bool) env('CARDIO_OCR', true),
        'ocr_lang' => env('CARDIO_OCR_LANG', 'rus'),
        'ocr_max_pages' => (int) env('CARDIO_OCR_MAX_PAGES', 150),
        // Источники, где все документы — кардиологические (без фильтра по МКБ).
        'cardiology_only_sources' => ['kazcts', 'endovascular'],
        // Специальности, по которым берём протоколы с emdel.kz.
        'emdel_specialties' => ['Кардиология', 'Кардиохирургия', 'Детская кардиология'],
        // Если найдено меньше этой доли от прошлого раза — не помечаем документы пропавшими (сайт мог сломаться).
        'missing_guard' => 0.5,
    ],

    /*
    | Оповещения о сбоях сборщиков в Telegram. Пусто — только запись в лог.
    */
    'alerts' => [
        'telegram_bot_token' => env('CARDIO_ALERT_TELEGRAM_TOKEN'),
        'telegram_chat_id' => env('CARDIO_ALERT_TELEGRAM_CHAT'),
    ],

];
