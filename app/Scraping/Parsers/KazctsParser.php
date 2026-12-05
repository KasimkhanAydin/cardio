<?php

namespace App\Scraping\Parsers;

/**
 * kazcts.kz/ru/npa-kp: одна страница со ссылками на PDF.
 * Папка NPA_KP — приказы (НПА), остальные — клинические протоколы и руководства.
 */
final class KazctsParser
{
    /**
     * @return list<array{url: string, title: string, kind: string}>
     */
    public static function list(string $html, string $pageUrl): array
    {
        $xp = Dom::xpath($html);
        $items = [];

        foreach ($xp->query('//a[@href]') as $a) {
            $href = $a->getAttribute('href');
            if (! preg_match('/\.pdf(\?|$)/i', $href)) {
                continue;
            }
            $url = Dom::absolute($href, $pageUrl);
            $title = HtmlText::text($a);
            if ($title === '' || isset($items[$url])) {
                continue;
            }
            $items[$url] = [
                'url' => $url,
                'title' => $title,
                'kind' => stripos($href, 'NPA') !== false ? 'legal_act' : 'protocol',
            ];
        }

        return array_values($items);
    }
}
