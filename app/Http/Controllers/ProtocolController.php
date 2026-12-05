<?php

namespace App\Http\Controllers;

use App\Models\Protocol;
use App\Support\Calculators;
use App\Support\ProtocolText;
use Illuminate\View\View;

class ProtocolController extends Controller
{
    public function show(Protocol $protocol): View
    {
        $protocol->load([
            'icdCodes',
            'nosologyGroup.parent',
            'currentVersion.source',
            'versionsLatestFirst.source',
            'legalActs',
            'supersededBy',
            'supersedes',
        ]);

        $version = $protocol->currentVersion ?? $protocol->versionsLatestFirst->first();
        $group = $protocol->nosologyGroup;
        $root = $group?->parent ?? $group;

        $calculators = Calculators::forGroup($group?->slug) ?: Calculators::forGroup($root?->slug);

        // История: более новый протокол (если этот устарел), редакции этого протокола по годам, заменённые им протоколы.
        $history = collect();
        if ($protocol->supersededBy) {
            $history->push(['year' => $protocol->supersededBy->year, 'title' => $protocol->supersededBy->title, 'url' => route('protocols.show', $protocol->supersededBy), 'status' => $protocol->supersededBy->status]);
        }

        $currentYear = $version?->year;
        $history->push(['year' => $currentYear ?? $protocol->year, 'title' => 'Эта редакция', 'url' => null, 'status' => $protocol->status]);
        $protocol->versionsLatestFirst
            ->filter(fn ($v) => $v->year !== null && $v->year !== $currentYear)
            ->groupBy('year')
            ->sortKeysDesc()
            ->each(fn ($versions, $year) => $history->push([
                'year' => $year,
                'title' => 'Прежняя редакция · '.$versions->map(fn ($v) => $v->source->name)->unique()->implode(', '),
                'url' => $versions->first()->source_url,
                'status' => \App\Enums\ProtocolStatus::Outdated,
            ]));

        foreach ($protocol->supersedes->sortByDesc('year') as $older) {
            $history->push(['year' => $older->year, 'title' => $older->title, 'url' => route('protocols.show', $older), 'status' => $older->status]);
        }

        return view('protocol', [
            'protocol' => $protocol,
            'version' => $version,
            'sections' => ProtocolText::sections($version?->text),
            'group' => $group,
            'root' => $root,
            'calculators' => $calculators,
            'history' => $history,
        ]);
    }
}
