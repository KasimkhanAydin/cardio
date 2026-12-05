<?php

namespace App\Scraping\Drivers;

use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Contracts\SourceDriver;
use App\Scraping\Discovered;
use App\Scraping\Fetched;
use App\Scraping\HttpClient;
use App\Scraping\Parsers\KazctsParser;
use App\Scraping\Parsers\PlainText;
use App\Scraping\PdfText;
use Illuminate\Support\Facades\File;

/**
 * kazcts.kz: страница со ссылками на PDF протоколов (папка Klinicheskie protokola) и приказов (NPA_KP).
 * PDF бывают сканами — тогда текст распознаётся (PdfText).
 */
class KazctsDriver implements SourceDriver
{
    public function __construct(private HttpClient $http, private PdfText $pdf) {}

    public function discover(Source $source): iterable
    {
        $html = $this->http->get($source->base_url)->body();

        foreach (KazctsParser::list($html, $source->base_url) as $item) {
            // Номер приказа — в имени файла: .../NPA_KP/647.pdf
            $file = rawurldecode(basename((string) parse_url($item['url'], PHP_URL_PATH)));
            $number = preg_match('/^(\d+)/', $file, $m) ? $m[1] : null;

            yield new Discovered($item['url'], $item['url'], $item['title'], $item['kind'], ['number' => $number]);
        }
    }

    public function fetch(Source $source, Discovered $doc, SourceItem $item): ?Fetched
    {
        $body = $this->http->get($doc->url)->body();
        $hash = hash('sha256', $body);
        if ($item->content_hash === $hash && $item->item_id !== null) {
            return null; // тот же файл — распознавать заново не нужно
        }

        $path = storage_path("app/sources/{$source->code}/{$hash}.pdf");
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $body);

        $pdf = $this->pdf->extract($path);

        return new Fetched(
            title: $doc->title,
            text: PlainText::fromPdfText($pdf['text']),
            sourceUrl: $doc->url,
            pageUrl: $source->base_url,
            mimeType: 'application/pdf',
            contentHash: $hash,
            filePath: "sources/{$source->code}/{$hash}.pdf",
            rawText: $pdf['text'],
            meta: ['ocr' => $pdf['ocr'], 'pages' => $pdf['pages'], 'number' => $doc->hints['number'] ?? null],
        );
    }
}
