<?php

namespace App\Search;

use App\Enums\ProtocolStatus;
use App\Models\Protocol;
use App\Models\SearchSynonym;
use App\Support\TitleNormalizer;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Индекс протоколов в Meilisearch: настройки (что искать, по чему фильтровать, синонимы) и документы.
 */
class ProtocolIndex
{
    /** Сколько символов текста протокола класть в индекс. Meilisearch учитывает ~65 тыс. слов на поле. */
    private const TEXT_LIMIT = 300_000;

    public function __construct(private Meilisearch $meili) {}

    public function settings(): array
    {
        return [
            // Порядок важен: совпадение в названии весит больше, чем в тексте.
            'searchableAttributes' => ['title', 'icd', 'icd_short', 'group', 'text'],
            'filterableAttributes' => ['id', 'root_group', 'type', 'age_group', 'status', 'year', 'is_demo'],
            'sortableAttributes' => ['year', 'title'],
            'displayedAttributes' => ['id', 'title', 'year', 'status', 'text'],
            // Последнее правило: при прочих равных действующие протоколы выше.
            'rankingRules' => ['words', 'typo', 'proximity', 'attribute', 'sort', 'exactness', 'is_active:desc', 'year:desc'],
            'typoTolerance' => ['disableOnAttributes' => ['icd', 'icd_short']],
            'synonyms' => $this->synonyms(),
            'pagination' => ['maxTotalHits' => 5000],
            'faceting' => ['maxValuesPerFacet' => 100],
        ];
    }

    /**
     * Синонимы в обе стороны: «фп» ↔ «фибрилляция предсердий», «мерцательная аритмия» → «фибрилляция предсердий».
     *
     * @return array<string, list<string>>
     */
    public function synonyms(): array
    {
        $map = [];
        foreach (SearchSynonym::query()->get() as $row) {
            $term = TitleNormalizer::normalize($row->term);
            foreach ($row->synonyms as $synonym) {
                $synonym = TitleNormalizer::normalize($synonym);
                $map[$term][] = $synonym;
                $map[$synonym][] = $term;
            }
        }

        return array_map(fn (array $list) => array_values(array_unique($list)), $map);
    }

    /** @return array<string, mixed> */
    public function document(Protocol $protocol): array
    {
        $codes = $protocol->icdCodes->pluck('code')->sort()->values();
        $group = $protocol->nosologyGroup;
        $root = $group?->parent ?? $group;

        return [
            'id' => $protocol->id,
            'title' => $protocol->title,
            'icd' => $codes->all(),
            'icd_short' => $codes->map(fn (string $c) => substr($c, 0, 3))->unique()->values()->all(),
            'group' => $group ? trim(($root && $root->id !== $group->id ? $root->name.' ' : '').$group->name) : null,
            'root_group' => $root?->slug,
            'type' => $protocol->type->value,
            'age_group' => $protocol->age_group->value,
            'status' => $protocol->status->value,
            'is_active' => $protocol->status === ProtocolStatus::Active ? 1 : 0,
            'year' => $protocol->year ?? 0,
            'is_demo' => (bool) $protocol->is_demo,
            'text' => mb_substr((string) $protocol->currentVersion?->text, 0, self::TEXT_LIMIT),
        ];
    }

    /**
     * Полная пересборка: настройки, все протоколы, удаление того, чего больше нет в базе.
     * Ошибки не роняют вызывающий код (сбор, демо-данные) — только пишутся в лог.
     *
     * @return int|null число проиндексированных протоколов или null, если Meilisearch недоступен
     */
    public function rebuild(bool $wait = false): ?int
    {
        if (! $this->meili->enabled()) {
            return null;
        }

        try {
            $task = $this->meili->updateSettings($this->settings());
            if ($wait) {
                $this->meili->wait($task['taskUid']);
            }

            $ids = [];
            Protocol::query()
                ->with(['icdCodes', 'nosologyGroup.parent', 'currentVersion'])
                ->chunkById(50, function ($protocols) use (&$ids, $wait) {
                    $task = $this->meili->addDocuments($protocols->map(fn (Protocol $p) => $this->document($p))->all());
                    $ids = array_merge($ids, $protocols->pluck('id')->all());
                    if ($wait) {
                        $this->meili->wait($task['taskUid']);
                    }
                });

            $task = $ids === []
                ? $this->meili->deleteAll()
                : $this->meili->deleteByFilter('id NOT IN ['.implode(',', $ids).']');
            if ($wait) {
                $this->meili->wait($task['taskUid']);
            }

            return count($ids);
        } catch (Throwable $e) {
            Log::warning('Не удалось обновить поисковый индекс: '.$e->getMessage());
            if ($wait) {
                throw $e;
            }

            return null;
        }
    }
}
