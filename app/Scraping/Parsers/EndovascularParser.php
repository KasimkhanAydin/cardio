<?php

namespace App\Scraping\Parsers;

use App\Support\IcdCodeExtractor;

/**
 * endovascular.kz: WordPress, протоколы — отдельные страницы с полным текстом в .entry-content.
 */
final class EndovascularParser
{
    private const SECTION = '/klinicheskie-protokoly-mz-rk/';

    /**
     * Ссылки на протоколы со страницы-списка (и из меню любой страницы сайта).
     *
     * @return list<array{url: string, title: string}>
     */
    public static function list(string $html, string $pageUrl): array
    {
        $xp = Dom::xpath($html);
        $items = [];

        foreach ($xp->query('//a[@href]') as $a) {
            $href = Dom::absolute($a->getAttribute('href'), $pageUrl);
            $path = (string) parse_url($href, PHP_URL_PATH);
            $pos = strpos($path, self::SECTION);
            if ($pos === false || trim(substr($path, $pos + strlen(self::SECTION)), '/') === '') {
                continue; // ссылка на сам раздел, а не на протокол
            }
            $url = rtrim(strtok($href, '?#'), '/').'/';
            $title = HtmlText::text($a);
            // Одна и та же ссылка бывает в меню (коротко) и в списке (полностью) — берём длинное название.
            if (! isset($items[$url]) || mb_strlen($title) > mb_strlen($items[$url]['title'])) {
                $items[$url] = ['url' => $url, 'title' => $title];
            }
        }

        return array_values(array_filter($items, fn (array $i) => $i['title'] !== ''));
    }

    /**
     * @return array{title: string, text: string, pdf_url: ?string, icd: list<string>}
     */
    public static function page(string $html, string $pageUrl): array
    {
        $xp = Dom::xpath($html);

        $content = $xp->query('//div[contains(concat(" ", normalize-space(@class), " "), " entry-content ")]')->item(0)
            ?? $xp->query('//article')->item(0)
            ?? $xp->query('//body')->item(0);

        $h1 = $content ? $xp->query('.//h1', $content)->item(0) : null;
        $title = $h1 ? HtmlText::text($h1) : '';
        if ($title === '') {
            $crumb = $xp->query('//*[contains(@class, "trail-end")]')->item(0);
            $title = $crumb ? HtmlText::text($crumb) : '';
        }

        $pdf = null;
        if ($content) {
            foreach ($xp->query('.//a[@href]', $content) as $a) {
                if (preg_match('/\.pdf(\?|$)/i', $a->getAttribute('href'))) {
                    $pdf = Dom::absolute($a->getAttribute('href'), $pageUrl);
                    break;
                }
            }
        }

        $text = $content ? HtmlText::fromNode($content) : '';

        return [
            'title' => $title,
            'text' => $text,
            'pdf_url' => $pdf,
            'icd' => IcdCodeExtractor::extract(mb_substr($text, 0, 6000)),
        ];
    }
}
