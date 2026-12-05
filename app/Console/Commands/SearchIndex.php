<?php

namespace App\Console\Commands;

use App\Search\Meilisearch;
use App\Search\ProtocolIndex;
use Illuminate\Console\Command;
use Throwable;

class SearchIndex extends Command
{
    protected $signature = 'cardio:search-index';

    protected $description = 'Пересобрать поисковый индекс протоколов в Meilisearch';

    public function handle(Meilisearch $meili, ProtocolIndex $index): int
    {
        if (! $meili->enabled()) {
            $this->warn('Meilisearch выключен (MEILISEARCH_ENABLED=false) — поиск работает по базе данных.');

            return self::SUCCESS;
        }

        try {
            $count = $index->rebuild(wait: true);
        } catch (Throwable $e) {
            $this->error('Не удалось обновить индекс: '.$e->getMessage());
            $this->line('Проверьте, что контейнер meilisearch запущен и MEILISEARCH_KEY в .env совпадает с ключом контейнера.');

            return self::FAILURE;
        }

        $this->info("В поисковом индексе протоколов: {$count}.");

        return self::SUCCESS;
    }
}
