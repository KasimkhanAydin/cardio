<?php

namespace App\Scraping\Drivers;

use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Contracts\SourceDriver;
use App\Scraping\Discovered;
use App\Scraping\Fetched;
use App\Scraping\HttpClient;
use App\Scraping\Parsers\EndovascularParser;

/**
 * endovascular.kz: протоколы — страницы WordPress с полным текстом, таблицей МКБ и ссылкой на PDF.
 */
class EndovascularDriver implements SourceDriver
{
    public function __construct(private HttpClient $http) {}

    public function discover(Source $source): iterable
    {
        $origin = parse_url($source->base_url, PHP_URL_SCHEME).'://'.parse_url($source->base_url, PHP_URL_HOST);
        $found = [];

        // Раздел протоколов + главная (в меню бывают ссылки, которых нет в разделе).
        foreach ([$source->base_url, $origin.'/ru/'] as $listUrl) {
            try {
                $html = $this->http->get($listUrl)->body();
            } catch (\Throwable $e) {
                if ($listUrl === $source->base_url) {
                    throw $e;
                }

                continue;
            }
            foreach (EndovascularParser::list($html, $listUrl) as $item) {
                if (! isset($found[$item['url']]) || mb_strlen($item['title']) > mb_strlen($found[$item['url']])) {
                    $found[$item['url']] = $item['title'];
                }
            }
        }

        foreach ($found as $url => $title) {
            yield new Discovered($url, $url, $title, 'protocol');
        }
    }

    public function fetch(Source $source, Discovered $doc, SourceItem $item): ?Fetched
    {
        $page = EndovascularParser::page($this->http->get($doc->url)->body(), $doc->url);
        $hash = hash('sha256', $page['text']);
        if ($item->content_hash === $hash && $item->item_id !== null) {
            return null;
        }

        return new Fetched(
            title: $page['title'] ?: $doc->title,
            text: $page['text'],
            sourceUrl: $page['pdf_url'] ?? $doc->url,
            pageUrl: $doc->url,
            mimeType: $page['pdf_url'] ? 'application/pdf' : 'text/html',
            contentHash: $hash,
            rawText: $page['text'],
            meta: ['icd' => $page['icd']],
        );
    }
}
