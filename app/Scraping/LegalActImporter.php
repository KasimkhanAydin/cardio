<?php

namespace App\Scraping;

use App\Enums\LegalActStatus;
use App\Enums\SourceItemStatus;
use App\Models\LegalAct;
use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\Parsers\LegalActMeta;

/**
 * Нормативные акты, найденные на сайтах-источниках (например, приказы на kazcts.kz).
 * Статус действия здесь неизвестен — его даст сборщик Әділет (этап 5).
 */
class LegalActImporter
{
    public function import(Source $source, SourceItem $item, Fetched $doc): string
    {
        $meta = LegalActMeta::parse($doc->title, $doc->rawText, $doc->meta['number'] ?? null);

        $act = LegalAct::query()->firstOrNew(['source_id' => $source->id, 'external_id' => mb_substr($item->external_key, 0, 255)]);
        $created = ! $act->exists;
        $changed = $created || $act->content_hash !== $doc->contentHash;

        $act->fill([
            'title' => $meta['title'] ?: $doc->title,
            'act_type' => $meta['act_type'],
            'number' => $meta['number'],
            'adopted_at' => $meta['adopted_at'],
            'source_url' => $doc->sourceUrl,
            'text' => $doc->text,
            'content_hash' => $doc->contentHash,
            'last_checked_at' => now(),
        ]);
        if ($created) {
            $act->status = LegalActStatus::Unknown;
            $act->first_seen_at = now();
        }
        $act->save();

        $item->forceFill([
            'item_type' => 'legal_act',
            'item_id' => $act->id,
            'status' => SourceItemStatus::Ok,
            'content_hash' => $doc->contentHash,
            'error' => null,
            'last_fetched_at' => now(),
        ])->save();

        return $created ? 'created' : ($changed ? 'updated' : 'unchanged');
    }
}
