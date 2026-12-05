<?php

namespace App\Jobs;

use App\Models\Source;
use App\Scraping\SourceSync;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Сбор одного источника в фоне (очередь scrape). Один источник не собирается дважды одновременно.
 */
class ScrapeSource implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public int $sourceId, public bool $force = false)
    {
        $this->onQueue('scrape');
    }

    public function uniqueId(): string
    {
        return 'source-'.$this->sourceId;
    }

    public function handle(SourceSync $sync): void
    {
        $source = Source::query()->find($this->sourceId);
        if ($source && $source->is_active) {
            $sync->run($source, force: $this->force);
        }
    }
}
