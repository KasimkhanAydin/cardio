<?php

namespace App\Scraping\Contracts;

use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Discovered;
use App\Scraping\Fetched;

/**
 * Драйвер одного сайта-источника. Новый сайт = новый класс + строка в config/cardio.php (drivers).
 */
interface SourceDriver
{
    /**
     * Все документы, которые сейчас есть на сайте.
     *
     * @return iterable<Discovered>
     */
    public function discover(Source $source): iterable;

    /**
     * Скачать и разобрать документ. Вернуть null, если он не изменился с прошлого раза
     * (сравнение с $item->content_hash), — тогда тяжёлая обработка (OCR) не нужна.
     */
    public function fetch(Source $source, Discovered $doc, SourceItem $item): ?Fetched;
}
