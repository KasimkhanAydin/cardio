<?php

namespace App\Scraping;

use App\Enums\AgeGroup;
use App\Enums\ProtocolStatus;
use App\Enums\ProtocolType;
use App\Enums\SourceItemStatus;
use App\Models\IcdCode;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\ProtocolVersion;
use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Parsers\DocumentMeta;
use App\Scraping\Parsers\ProtocolTitle;
use App\Support\IcdCodeExtractor;
use App\Support\TitleNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Превращает скачанный документ в карточку протокола и её версию.
 *
 * Правила:
 *  - один протокол = одна карточка, даже если он есть на нескольких сайтах (склейка по названию и типу);
 *  - каждый документ из каждого источника — отдельная версия;
 *  - действующая версия — самая свежая по году, при равенстве — из источника с большим приоритетом;
 *  - если все версии помечены источником как архивные — протокол «Устарел».
 */
class ProtocolImporter
{
    /**
     * @return string created | updated | unchanged | skipped
     */
    public function import(Source $source, SourceItem $item, Fetched $doc): string
    {
        $parsed = ProtocolTitle::parse($doc->title);
        if ($parsed['title'] === '') {
            return 'skipped';
        }
        $meta = DocumentMeta::fromText($doc->rawText !== '' ? $doc->rawText : $doc->text);

        $icdAll = array_values(array_unique(array_merge(
            $doc->meta['icd'] ?? [],
            IcdCodeExtractor::extract(mb_substr($doc->text, 0, 8000)),
        )));
        $ranges = config('cardio.cardiology_icd_ranges');
        $cardioIcd = array_values(array_filter($icdAll, fn (string $c) => IcdCodeExtractor::isCardiology($c, $ranges)));

        if (! $this->isCardiology($source, $parsed['title'], $cardioIcd)) {
            $item->forceFill(['status' => SourceItemStatus::Ok, 'content_hash' => $doc->contentHash, 'item_type' => null, 'item_id' => null, 'error' => 'не кардиология — пропущено'])->save();

            return 'skipped';
        }

        return DB::transaction(function () use ($source, $item, $doc, $parsed, $meta, $cardioIcd) {
            $protocol = $this->findCard($item, $parsed['title'], $parsed['type'], $cardioIcd);
            $created = $protocol === null;

            if ($created) {
                $protocol = Protocol::query()->create([
                    'title' => $parsed['title'],
                    'type' => $parsed['type'],
                    'age_group' => $parsed['age_group'] ?? $meta['age_group'] ?? AgeGroup::Unknown->value,
                    'status' => ProtocolStatus::Active,
                    'first_seen_at' => now(),
                    'last_checked_at' => now(),
                ]);
            } elseif ($protocol->age_group === AgeGroup::Unknown && ($parsed['age_group'] ?? $meta['age_group'])) {
                $protocol->age_group = $parsed['age_group'] ?? $meta['age_group'];
            }

            $version = ProtocolVersion::query()->firstOrNew([
                'protocol_id' => $protocol->id,
                'source_id' => $source->id,
                'content_hash' => $doc->contentHash,
            ]);
            $isNewVersion = ! $version->exists;

            $version->fill([
                'title' => $parsed['title'],
                'source_url' => $doc->sourceUrl,
                'source_page_url' => $doc->pageUrl,
                'file_path' => $doc->filePath,
                'mime_type' => $doc->mimeType,
                'text' => $doc->text,
                'year' => $doc->meta['year'] ?? $meta['year'],
                'approved_at' => $meta['approved_at'],
                'okk_number' => $meta['okk_number'],
                'is_archived' => (bool) ($doc->meta['archived'] ?? false),
                'source_item_id' => $item->id,
                'meta' => array_filter([
                    'ocr' => $doc->meta['ocr'] ?? null,
                    'pages' => $doc->meta['pages'] ?? null,
                    'origin_url' => $doc->meta['origin_url'] ?? null,
                ], fn ($v) => $v !== null),
            ]);
            if ($isNewVersion) {
                $version->fetched_at = now();
            }
            $version->save();

            $this->syncIcd($protocol, $cardioIcd);
            if ($protocol->nosology_group_id === null) {
                $protocol->nosology_group_id = $this->classify($parsed['title'], $parsed['type'], $cardioIcd)?->id;
            }
            $protocol->save();

            $this->refresh($protocol);

            $item->forceFill([
                'item_type' => 'protocol',
                'item_id' => $protocol->id,
                'status' => SourceItemStatus::Ok,
                'content_hash' => $doc->contentHash,
                'error' => null,
                'last_fetched_at' => now(),
            ])->save();

            return $created ? 'created' : ($isNewVersion ? 'updated' : 'unchanged');
        });
    }

    /**
     * Пересчитать карточку по её версиям: действующая версия, год, номер ОКК, статус.
     */
    public function refresh(Protocol $protocol): void
    {
        $versions = $protocol->versions()->with('source', 'sourceItem')->get();
        if ($versions->isEmpty()) {
            return;
        }

        $current = $versions->sortByDesc(fn (ProtocolVersion $v) => [
            $v->is_archived ? 0 : 1,
            $v->year ?? 0,
            $v->source?->priority ?? 0,
            $v->fetched_at?->getTimestamp() ?? 0,
        ])->first();

        $allArchived = $versions->every(fn (ProtocolVersion $v) => $v->is_archived);
        $allMissing = $versions->every(fn (ProtocolVersion $v) => $v->sourceItem?->status === SourceItemStatus::Missing);

        $status = match (true) {
            $protocol->superseded_by_id !== null, $allArchived => ProtocolStatus::Outdated,
            $allMissing => ProtocolStatus::MissingInSource,
            default => ProtocolStatus::Active,
        };

        $protocol->forceFill([
            'current_version_id' => $current->id,
            'year' => $current->year,
            'approved_at' => $current->approved_at,
            'okk_number' => $current->okk_number,
            'status' => $status,
            'last_checked_at' => now(),
        ])->save();
    }

    private function isCardiology(Source $source, string $title, array $cardioIcd): bool
    {
        if (in_array($source->code, config('cardio.scrape.cardiology_only_sources', []), true) || $cardioIcd !== []) {
            return true;
        }

        $normalized = TitleNormalizer::normalize($title);
        foreach (NosologyGroup::query()->whereNull('parent_id')->get() as $group) {
            foreach ($group->keywords ?? [] as $keyword) {
                if ($this->containsWords($normalized, $keyword)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Ищем существующую карточку: по уже привязанной ссылке, по совпадению названия,
     * или по названию-«продолжению» (одно название начинается с другого) при общих кодах МКБ.
     */
    private function findCard(SourceItem $item, string $title, string $type, array $icd): ?Protocol
    {
        if ($item->item_type === 'protocol' && $item->item_id) {
            $linked = Protocol::query()->find($item->item_id);
            if ($linked) {
                return $linked;
            }
        }

        $normalized = TitleNormalizer::normalize($title);
        $base = Protocol::query()->where('is_demo', false)->where('type', $type);

        $exact = (clone $base)->where('normalized_title', $normalized)->first();
        if ($exact) {
            return $exact;
        }

        $stem = mb_substr($normalized, 0, 30);
        if (mb_strlen($stem) < 12) {
            return null;
        }

        /** @var Collection<int, Protocol> $candidates */
        $candidates = (clone $base)->where('normalized_title', 'like', $stem.'%')->with('icdCodes')->get();

        return $candidates->first(function (Protocol $p) use ($normalized, $icd) {
            $continues = str_starts_with($normalized, $p->normalized_title.' ') || str_starts_with($p->normalized_title, $normalized.' ');
            $codes = $p->icdCodes->pluck('code')->all();
            $overlap = $icd === [] || $codes === [] || array_intersect($icd, $codes) !== [];

            return $continues && $overlap;
        });
    }

    private function syncIcd(Protocol $protocol, array $codes): void
    {
        if ($codes === []) {
            return;
        }
        $ids = collect($codes)->map(fn (string $code) => IcdCode::query()->firstOrCreate(['code' => $code])->id);
        $protocol->icdCodes()->syncWithoutDetaching($ids);
    }

    private function classify(string $title, string $type, array $icd): ?NosologyGroup
    {
        $groups = NosologyGroup::query()->get();

        // По кодам МКБ: самая точная группа для каждого кода, побеждает самая частая.
        $votes = [];
        foreach ($icd as $code) {
            $group = NosologyGroup::bestMatchForIcd($groups, $code);
            if ($group) {
                $votes[$group->id] = ($votes[$group->id] ?? 0) + 1;
            }
        }
        if ($votes !== []) {
            arsort($votes);

            return $groups->firstWhere('id', array_key_first($votes));
        }

        // Без кодов — по словам в названии; вмешательства и реабилитация — в свои группы.
        $normalized = TitleNormalizer::normalize($title);
        $byKeyword = $groups->filter(fn (NosologyGroup $g) => collect($g->keywords ?? [])
            ->contains(fn (string $k) => $this->containsWords($normalized, $k)))
            ->sortByDesc(fn (NosologyGroup $g) => $g->parent_id !== null) // подгруппа точнее группы
            ->first();

        return $byKeyword
            ?? match ($type) {
                ProtocolType::Rehabilitation->value => $groups->firstWhere('slug', 'rehabilitation'),
                ProtocolType::Intervention->value => $groups->firstWhere('slug', 'interventions'),
                default => null,
            };
    }

    /** Каждое слово ключа (как начало слова) встречается в нормализованном названии. */
    private function containsWords(string $normalized, string $keyword): bool
    {
        foreach (explode(' ', TitleNormalizer::normalize($keyword)) as $word) {
            if ($word !== '' && ! preg_match('/(?<!\p{L})'.preg_quote($word, '/').'/u', $normalized)) {
                return false;
            }
        }

        return true;
    }
}
