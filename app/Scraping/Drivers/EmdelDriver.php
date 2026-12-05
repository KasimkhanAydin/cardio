<?php

namespace App\Scraping\Drivers;

use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Contracts\SourceDriver;
use App\Scraping\Discovered;
use App\Scraping\Fetched;
use App\Scraping\HttpClient;
use App\Scraping\Parsers\EmdelParser;

/**
 * emdel.kz: тот же открытый API, которым пользуется сайт (список по специальности и карточка протокола).
 * У каждого протокола есть поле version — если оно не изменилось, карточку повторно не скачиваем.
 */
class EmdelDriver implements SourceDriver
{
    public const API = 'https://api.emdel.kz/api/v1/public/protocols';

    public function __construct(private HttpClient $http) {}

    public function discover(Source $source): iterable
    {
        $seen = [];

        foreach (config('cardio.scrape.emdel_specialties', ['Кардиология']) as $specialty) {
            $page = 1;
            do {
                $list = EmdelParser::list($this->http->json(self::API, ['specialty' => $specialty, 'page' => $page]));
                foreach ($list['items'] as $item) {
                    if (isset($seen[$item['slug']])) {
                        continue;
                    }
                    $seen[$item['slug']] = true;

                    yield new Discovered(
                        externalKey: $item['slug'],
                        url: 'https://emdel.kz/protocols/view/?slug='.rawurlencode($item['slug']),
                        title: $item['title'],
                        kind: 'protocol',
                        hints: ['version' => $item['version'], 'year' => $item['year'], 'icd' => $item['icd']],
                    );
                }
                $page++;
            } while ($page <= $list['pages'] && $page <= 100);
        }
    }

    public function fetch(Source $source, Discovered $doc, SourceItem $item): ?Fetched
    {
        $version = $doc->hints['version'] ?? null;
        $hint = $version ? 'v:'.mb_substr($version, 0, 60) : null;
        if ($hint !== null && $item->content_hash === $hint && $item->item_id !== null) {
            return null;
        }

        $data = EmdelParser::document($this->http->json(self::API.'/'.rawurlencode($doc->externalKey)));

        return new Fetched(
            title: $data['title'] ?: $doc->title,
            text: $data['text'],
            sourceUrl: $doc->url,
            pageUrl: $doc->url,
            mimeType: 'text/html',
            contentHash: $hint ?? hash('sha256', $data['text']),
            rawText: $data['text'],
            meta: [
                'year' => $data['year'],
                'icd' => $data['icd'],
                'archived' => $data['archived'],
                'origin_url' => $data['origin_url'],
            ],
        );
    }
}
