<?php

namespace App\Search;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Небольшой клиент HTTP-API Meilisearch (без отдельного пакета).
 * https://www.meilisearch.com/docs/reference/api/overview
 */
class Meilisearch
{
    public function enabled(): bool
    {
        return (bool) config('cardio.meilisearch.enabled');
    }

    /** Включён и отвечает. Результат проверки помнится 30 секунд, чтобы не спрашивать на каждый запрос. */
    public function available(): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        return Cache::remember('meilisearch:health', 30, function () {
            try {
                return $this->client()->timeout(2)->get('/health')->json('status') === 'available';
            } catch (Throwable) {
                return false;
            }
        });
    }

    public function index(): string
    {
        return (string) config('cardio.meilisearch.index', 'protocols');
    }

    /** @return array<string, mixed> */
    public function search(array $params): array
    {
        return $this->call('post', "/indexes/{$this->index()}/search", $params);
    }

    /** @return array{taskUid: int} */
    public function updateSettings(array $settings): array
    {
        return $this->call('patch', "/indexes/{$this->index()}/settings", $settings);
    }

    /** @return array{taskUid: int} */
    public function addDocuments(array $documents): array
    {
        return $this->call('post', "/indexes/{$this->index()}/documents?primaryKey=id", $documents);
    }

    /** @return array{taskUid: int} */
    public function deleteByFilter(string $filter): array
    {
        return $this->call('post', "/indexes/{$this->index()}/documents/delete", ['filter' => $filter]);
    }

    /** @return array{taskUid: int} */
    public function deleteAll(): array
    {
        return $this->call('delete', "/indexes/{$this->index()}/documents");
    }

    /** Дождаться выполнения фоновой задачи Meilisearch (для команды переиндексации). */
    public function wait(int $taskUid, int $seconds = 120): array
    {
        $deadline = microtime(true) + $seconds;
        do {
            $task = $this->call('get', "/tasks/{$taskUid}");
            if (in_array($task['status'] ?? null, ['succeeded', 'failed', 'canceled'], true)) {
                if ($task['status'] !== 'succeeded') {
                    throw new RuntimeException('Meilisearch: '.($task['error']['message'] ?? $task['status']));
                }

                return $task;
            }
            usleep(250_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException("Meilisearch: задача {$taskUid} не завершилась за {$seconds} с");
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $response = $body === null ? $this->client()->{$method}($path) : $this->client()->{$method}($path, $body);

        if (! $response->successful()) {
            throw new RuntimeException("Meilisearch {$method} {$path}: HTTP {$response->status()} ".mb_substr($response->body(), 0, 300));
        }

        return $response->json() ?? [];
    }

    private function client(): PendingRequest
    {
        $client = Http::baseUrl(rtrim((string) config('cardio.meilisearch.host'), '/'))
            ->timeout((int) config('cardio.meilisearch.timeout', 5))
            ->acceptJson()
            ->asJson();

        $key = config('cardio.meilisearch.key');

        return $key ? $client->withToken($key) : $client;
    }
}
