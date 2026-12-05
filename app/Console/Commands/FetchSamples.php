<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Скачивает образцы страниц и документов с сайтов-источников в папку samples/.
 * По ним пишутся и тестируются сборщики (этап 2). Запускается вручную один раз.
 */
class FetchSamples extends Command
{
    protected $signature = 'cardio:fetch-samples
        {--limit=3 : Сколько документов скачать с каждого сайта}
        {--dir= : Куда сохранить (по умолчанию samples/ в корне проекта)}';

    protected $description = 'Скачать образцы страниц и PDF с сайтов-источников для разработки сборщиков';

    /** Страницы со списками и шаблон ссылок на отдельные протоколы. */
    private const TARGETS = [
        'kazcts' => [
            'lists' => ['https://kazcts.kz/ru/npa-kp'],
            'pattern' => '~href=["\']([^"\']+\.pdf)["\']~i',
        ],
        'endovascular' => [
            'lists' => [
                'https://endovascular.kz/ru/',
                'https://endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/',
            ],
            'pattern' => '~href=["\']([^"\']*/klinicheskie-protokoly-mz-rk/[^"\'#?]+)["\']~i',
        ],
        'emdel' => [
            'lists' => ['https://emdel.kz/protocols/'],
            'pattern' => '~href=["\']([^"\']*/protocols/view/\?slug=[^"\']+)["\']~i',
        ],
    ];

    public function handle(): int
    {
        $root = $this->option('dir') ?: base_path('samples');
        $limit = max(1, (int) $this->option('limit'));
        $manifest = [];
        $problems = 0;

        foreach (self::TARGETS as $code => $target) {
            $dir = $root.'/'.$code;
            File::ensureDirectoryExists($dir);
            $this->line("<info>{$code}</info>");

            $links = [];
            foreach ($target['lists'] as $i => $listUrl) {
                $page = $this->download($listUrl);
                if ($page === null) {
                    $problems++;

                    continue;
                }
                $file = 'list-'.($i + 1).'.html';
                File::put($dir.'/'.$file, $page['body']);
                $manifest[] = ['source' => $code, 'kind' => 'list', 'url' => $listUrl, 'file' => $code.'/'.$file, 'content_type' => $page['type']];
                $this->line("  список: {$listUrl} → {$file}");

                preg_match_all($target['pattern'], $page['body'], $m);
                foreach ($m[1] as $href) {
                    $links[] = $this->absolute(html_entity_decode($href), $listUrl);
                }
            }

            $links = array_slice(array_values(array_unique($links)), 0, $limit);
            if ($links === []) {
                $this->warn('  ссылок на протоколы не найдено — пришлите list-*.html, шаблон ссылки поправим');
                $problems++;
            }

            foreach ($links as $n => $url) {
                $doc = $this->download($url);
                if ($doc === null) {
                    $problems++;

                    continue;
                }
                $ext = str_contains($doc['type'], 'pdf') ? 'pdf' : 'html';
                $file = sprintf('item-%d-%s.%s', $n + 1, Str::limit(Str::slug(basename(parse_url($url, PHP_URL_PATH) ?: 'doc'), '-', 'ru'), 60, ''), $ext);
                File::put($dir.'/'.$file, $doc['body']);
                $manifest[] = ['source' => $code, 'kind' => 'item', 'url' => $url, 'file' => $code.'/'.$file, 'content_type' => $doc['type']];
                $this->line("  документ: {$url} → {$file}");
            }
        }

        File::put($root.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->newLine();
        $this->info('Сохранено файлов: '.count($manifest).' → '.$root);
        if ($problems > 0) {
            $this->warn("Проблем: {$problems} (подробности выше). Отправьте то, что скачалось, — разберёмся.");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{body: string, type: string}|null
     */
    private function download(string $url): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (KardioKP sample fetcher; +'.config('app.url').')',
                'Accept-Language' => 'ru,kk;q=0.8,en;q=0.5',
            ])->timeout(40)
                ->retry(2, 1500, fn ($e) => $e instanceof ConnectionException, throw: false)
                ->get($url);

            if (! $response->successful()) {
                $this->warn("  {$url}: HTTP {$response->status()}");

                return null;
            }

            return ['body' => $response->body(), 'type' => (string) $response->header('Content-Type')];
        } catch (Throwable $e) {
            $this->warn("  {$url}: {$e->getMessage()}");

            return null;
        }
    }

    private function absolute(string $href, string $base): string
    {
        if (preg_match('~^https?://~i', $href)) {
            return $href;
        }
        $parts = parse_url($base);
        $origin = $parts['scheme'].'://'.$parts['host'];
        if (str_starts_with($href, '//')) {
            return $parts['scheme'].':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }
        $path = rtrim(dirname($parts['path'] ?? '/').'/', '/');

        return $origin.$path.'/'.$href;
    }
}
