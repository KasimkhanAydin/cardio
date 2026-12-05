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

        // История: более новая редакция (если эта устарела), эта, более старые.
        $history = collect();
        if ($protocol->supersededBy) {
            $history->push(['year' => $protocol->supersededBy->year, 'title' => $protocol->supersededBy->title, 'url' => route('protocols.show', $protocol->supersededBy), 'protocol' => $protocol->supersededBy]);
        }
        $history->push(['year' => $protocol->year, 'title' => 'Эта редакция', 'url' => null, 'protocol' => $protocol]);
        foreach ($protocol->supersedes->sortByDesc('year') as $older) {
            $history->push(['year' => $older->year, 'title' => $older->title, 'url' => route('protocols.show', $older), 'protocol' => $older]);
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
