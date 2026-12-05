<?php

namespace App\Scraping;

/**
 * Скачанный и разобранный документ.
 */
final readonly class Fetched
{
    /**
     * @param  string  $text  текст в формате сайта (## разделы, - пункты)
     * @param  string  $rawText  исходный текст (для поиска номера и даты приказа)
     * @param  string  $sourceUrl  адрес документа (PDF или страница) — для кнопки «Открыть»
     * @param  string  $pageUrl  страница источника, где документ найден
     * @param  string  $contentHash  отпечаток содержимого: по нему видно, изменился ли документ
     * @param  array<string, mixed>  $meta  year, icd, archived, approved_at, okk_number, ocr, origin_url, number…
     */
    public function __construct(
        public string $title,
        public string $text,
        public string $sourceUrl,
        public string $pageUrl,
        public string $mimeType,
        public string $contentHash,
        public ?string $filePath = null,
        public string $rawText = '',
        public array $meta = [],
    ) {}
}
