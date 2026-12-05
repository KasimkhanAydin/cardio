<?php

namespace App\Scraping;

use App\Enums\ProtocolStatus;
use App\Enums\ScrapeRunStatus;
use App\Enums\SourceItemStatus;
use App\Models\Protocol;
use App\Models\ScrapeRun;
use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Contracts\SourceDriver;
use App\Search\ProtocolIndex;
use App\Support\Alerts;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

/**
 * Один сбор по источнику: найти документы → скачать изменившиеся → импортировать →
 * отметить пропавшие → записать итог в журнал (scrape_runs) и при проблемах оповестить.
 */
class SourceSync
{
    public function __construct(
        private ProtocolImporter $protocols,
        private LegalActImporter $legalActs,
    ) {}

    /**
     * @param  (callable(string): void)|null  $progress  для вывода хода работы в консоль
     * @param  bool  $force  разобрать заново и неизменившиеся документы (после улучшения разборщиков)
     */
    public function run(Source $source, ?callable $progress = null, bool $force = false): ScrapeRun
    {
        $say = $progress ?? fn (string $m) => null;
        $startedAt = now();
        $run = ScrapeRun::query()->create([
            'source_id' => $source->id,
            'status' => ScrapeRunStatus::Running,
            'started_at' => $startedAt,
            'found' => 0, 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'missing' => 0, 'failed' => 0,
        ]);
        $source->forceFill(['last_run_at' => $startedAt, 'last_status' => ScrapeRunStatus::Running])->save();

        $previouslyKnown = SourceItem::query()->where('source_id', $source->id)->where('status', '!=', SourceItemStatus::Missing->value)->count();

        try {
            $driver = $this->driver($source);

            foreach ($driver->discover($source) as $doc) {
                $run->found++;
                $item = $this->touchItem($source, $doc, $startedAt);
                if ($force) {
                    $item->content_hash = null; // только в памяти: драйвер скачает и разберёт документ заново
                }

                try {
                    $fetched = $driver->fetch($source, $doc, $item);
                    if ($fetched === null) {
                        $run->unchanged++;
                        $this->revive($item);
                        $say("  без изменений: {$doc->title}");

                        continue;
                    }

                    $result = $doc->kind === 'legal_act'
                        ? $this->legalActs->import($source, $item, $fetched)
                        : $this->protocols->import($source, $item, $fetched);

                    match ($result) {
                        'created' => $run->created++,
                        'updated' => $run->updated++,
                        default => $run->unchanged++,
                    };
                    $say("  {$result}: {$doc->title}");
                } catch (Throwable $e) {
                    $run->failed++;
                    $item->forceFill(['status' => SourceItemStatus::Error, 'error' => mb_substr($e->getMessage(), 0, 2000)])->save();
                    report($e);
                    $say("  ОШИБКА: {$doc->title} — {$e->getMessage()}");
                }

                $run->save();
            }

            if ($run->found === 0) {
                throw new RuntimeException('Не найдено ни одного документа — возможно, на сайте изменилась вёрстка.');
            }

            // Если найдено намного меньше, чем раньше, сайт мог отдать неполную страницу — пропавшими не помечаем.
            $guard = (float) config('cardio.scrape.missing_guard', 0.5);
            if ($previouslyKnown > 0 && $run->found < $previouslyKnown * $guard) {
                $run->error = "Найдено {$run->found} документов вместо примерно {$previouslyKnown} — пропавшие не отмечены, проверьте сайт.";
            } else {
                $run->missing = $this->markMissing($source, $startedAt);
            }

            $run->status = $run->failed > 0 || $run->error ? ScrapeRunStatus::Partial : ScrapeRunStatus::Success;
        } catch (Throwable $e) {
            report($e);
            $run->status = ScrapeRunStatus::Failed;
            $run->error = mb_substr($e->getMessage(), 0, 2000);
        }

        $run->finished_at = now();
        $run->save();

        $source->forceFill([
            'last_status' => $run->status,
            'last_success_at' => $run->status === ScrapeRunStatus::Failed ? $source->last_success_at : $run->finished_at,
        ])->save();

        if ($run->status !== ScrapeRunStatus::Failed) {
            app(ProtocolIndex::class)->rebuild(); // поиск видит новые и изменённые протоколы
        }

        if ($run->status !== ScrapeRunStatus::Success) {
            Alerts::send("сбор {$source->name}: {$run->status->label()}. Найдено {$run->found}, ошибок {$run->failed}. ".($run->error ?? ''));
        }

        return $run;
    }

    private function driver(Source $source): SourceDriver
    {
        $class = config('cardio.drivers.'.$source->driver);
        if (! $class || ! class_exists($class)) {
            throw new RuntimeException("Нет драйвера «{$source->driver}» для источника {$source->name}");
        }

        return app($class);
    }

    private function touchItem(Source $source, Discovered $doc, Carbon $now): SourceItem
    {
        $item = SourceItem::query()->firstOrNew([
            'source_id' => $source->id,
            'external_key' => mb_substr($doc->externalKey, 0, 500),
        ]);
        $item->url = $doc->url;
        $item->title = $doc->title;
        $item->last_seen_at = $now;
        $item->first_seen_at ??= $now;
        $item->save();

        return $item;
    }

    /** Документ снова на месте: снять пометку «пропал» и пересчитать статус протокола. */
    private function revive(SourceItem $item): void
    {
        if ($item->status === SourceItemStatus::Missing || $item->status === SourceItemStatus::Error) {
            $item->forceFill(['status' => SourceItemStatus::Ok, 'error' => null])->save();
            if ($item->item_type === 'protocol' && ($protocol = Protocol::query()->find($item->item_id))) {
                $this->protocols->refresh($protocol);
            }
        }
    }

    /** Ссылки, которых не было в этом сборе, помечаются пропавшими; протоколы без единой живой ссылки — «Не найден в источнике». */
    private function markMissing(Source $source, Carbon $startedAt): int
    {
        $gone = SourceItem::query()
            ->where('source_id', $source->id)
            ->where('last_seen_at', '<', $startedAt)
            ->where('status', '!=', SourceItemStatus::Missing->value)
            ->get();

        foreach ($gone as $item) {
            $item->forceFill(['status' => SourceItemStatus::Missing])->save();
        }

        $protocolIds = $gone->where('item_type', 'protocol')->pluck('item_id')->filter()->unique();
        foreach (Protocol::query()->whereIn('id', $protocolIds)->get() as $protocol) {
            $this->protocols->refresh($protocol);
            if ($protocol->status === ProtocolStatus::MissingInSource) {
                Alerts::send("протокол «{$protocol->title}» пропал из всех источников — проверьте, не отменён ли он.");
            }
        }

        return $gone->count();
    }
}
