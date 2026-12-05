<?php

namespace App\Console\Commands;

use App\Models\Protocol;
use App\Scraping\ProtocolImporter;
use App\Search\ProtocolIndex;
use Illuminate\Console\Command;

class Reclassify extends Command
{
    protected $signature = 'cardio:reclassify';

    protected $description = 'Заново разложить протоколы по нозологиям (после правки каталога или правил)';

    public function handle(ProtocolImporter $importer, ProtocolIndex $index): int
    {
        $changed = 0;
        $protocols = Protocol::query()->where('is_demo', false)->with('icdCodes', 'nosologyGroup')->get();

        foreach ($protocols as $protocol) {
            $group = $importer->classify($protocol);
            if ($protocol->nosology_group_id !== $group?->id) {
                $this->line(sprintf('%s: %s → %s', $protocol->title, $protocol->nosologyGroup?->name ?? '—', $group?->name ?? '—'));
                $protocol->forceFill(['nosology_group_id' => $group?->id])->saveQuietly();
                $changed++;
            }
        }

        if ($changed > 0) {
            $index->rebuild();
        }
        $this->info("Проверено {$protocols->count()}, перенесено {$changed}.");

        return self::SUCCESS;
    }
}
