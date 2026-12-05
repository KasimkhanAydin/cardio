<?php

namespace App\Scraping;

/**
 * Документ, найденный на странице-списке источника (ещё не скачан).
 */
final readonly class Discovered
{
    /**
     * @param  string  $externalKey  устойчивый ключ документа в источнике (обычно адрес)
     * @param  string  $kind  protocol | legal_act
     * @param  array<string, mixed>  $hints  что известно уже из списка: год, коды МКБ, версия, номер приказа
     */
    public function __construct(
        public string $externalKey,
        public string $url,
        public string $title,
        public string $kind = 'protocol',
        public array $hints = [],
    ) {}
}
