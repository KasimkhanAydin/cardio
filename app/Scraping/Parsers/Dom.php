<?php

namespace App\Scraping\Parsers;

use DOMDocument;
use DOMXPath;

/**
 * Загрузка HTML в DOM без ошибок от «грязной» разметки и с правильной кодировкой UTF-8.
 */
final class Dom
{
    public static function xpath(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        // <br> → пробел, иначе textContent склеивает слова: «Одобрено<br>Объединенной» → «ОдобреноОбъединенной».
        foreach (iterator_to_array($doc->getElementsByTagName('br')) as $br) {
            $br->parentNode?->replaceChild($doc->createTextNode(' '), $br);
        }

        return new DOMXPath($doc);
    }

    /** Абсолютный адрес ссылки относительно страницы; пробелы и кириллица в пути кодируются. */
    public static function absolute(string $href, string $base): string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $parts = parse_url($base);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');

        if (preg_match('~^https?://~i', $href)) {
            $url = $href;
        } elseif (str_starts_with($href, '//')) {
            $url = ($parts['scheme'] ?? 'https').':'.$href;
        } elseif (str_starts_with($href, '/')) {
            $url = $origin.$href;
        } else {
            $dir = rtrim(preg_replace('~/[^/]*$~', '/', $parts['path'] ?? '/'), '/');
            $url = $origin.$dir.'/'.$href;
        }

        // Кодируем пробелы и не-ASCII символы, уже закодированное (%D0…) не трогаем.
        return preg_replace_callback('/[^\x21-\x7E]/u', fn (array $m) => rawurlencode($m[0]), $url);
    }
}
