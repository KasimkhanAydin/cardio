<?php

namespace App\Console\Commands;

use App\Jobs\ScrapeSource;
use App\Models\Source;
use App\Scraping\SourceSync;
use Illuminate\Console\Command;

class Scrape extends Command
{
    protected $signature = 'cardio:scrape
        {sources?* : Коды источников (kazcts, endovascular, emdel). Без указания — все активные}
        {--sync : Выполнить сразу в этой консоли, а не в фоновой очереди}
        {--force : Разобрать заново и неизменившиеся документы (после улучшения разборщиков; сканы распознаются снова)}';

    protected $description = 'Собрать протоколы и НПА с сайтов-источников';

    public function handle(SourceSync $sync): int
    {
        $codes = $this->argument('sources');
        $sources = Source::query()
            ->active()
            ->whereIn('driver', array_keys(config('cardio.drivers')))
            ->when($codes, fn ($q) => $q->whereIn('code', $codes))
            ->orderByDesc('priority')
            ->get();

        if ($sources->isEmpty()) {
            $this->warn('Нет активных источников с подключённым сборщиком'.($codes ? ': '.implode(', ', $codes) : '').'.');

            return self::FAILURE;
        }

        foreach ($sources as $source) {
            if (! $this->option('sync')) {
                ScrapeSource::dispatch($source->id, (bool) $this->option('force'));
                $this->line("В очереди: {$source->name}");

                continue;
            }

            $this->info("== {$source->name}");
            $run = $sync->run($source, fn (string $m) => $this->line($m), (bool) $this->option('force'));
            $this->line(sprintf(
                'Итог: %s · найдено %d · новых %d · обновлено %d · без изменений %d · пропало %d · ошибок %d%s',
                $run->status->label(), $run->found, $run->created, $run->updated, $run->unchanged, $run->missing, $run->failed,
                $run->error ? "\n".$run->error : '',
            ));
        }

        if (! $this->option('sync')) {
            $this->info('Ход сбора: make logs (или docker compose logs -f queue).');
        }

        return self::SUCCESS;
    }
}
