<?php

namespace App\Scraping;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HTTP-клиент сборщиков: свой User-Agent, таймауты, повтор при обрыве связи
 * и пауза между запросами, чтобы бережно относиться к сайтам-источникам.
 */
class HttpClient
{
    private float $lastRequestAt = 0.0;

    public function get(string $url, array $query = []): Response
    {
        $this->pause();

        // Параметры — прямо в адрес: так полный запрос виден в ошибках и журнале.
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $response = Http::withHeaders([
            'User-Agent' => config('cardio.scrape.user_agent'),
            'Accept-Language' => 'ru,kk;q=0.8,en;q=0.5',
        ])
            ->timeout(config('cardio.scrape.timeout', 60))
            ->retry(3, 2000, fn ($e) => $e instanceof ConnectionException, throw: false)
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("HTTP {$response->status()} при запросе {$url}");
        }

        return $response;
    }

    public function json(string $url, array $query = []): array
    {
        $data = $this->get($url, $query)->json();
        if (! is_array($data)) {
            throw new RuntimeException("Ответ {$url} — не JSON");
        }

        return $data;
    }

    private function pause(): void
    {
        $delay = config('cardio.scrape.delay_ms', 0) / 1000;
        $wait = $this->lastRequestAt + $delay - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
        $this->lastRequestAt = microtime(true);
    }
}
