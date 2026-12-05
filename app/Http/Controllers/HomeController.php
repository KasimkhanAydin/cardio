<?php

namespace App\Http\Controllers;

use App\Enums\ProtocolStatus;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\Source;
use App\Services\ProtocolSearch;
use App\Services\UpdatesFeed;
use App\Support\Calculators;
use App\Support\IcdLabel;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ProtocolSearch $search, UpdatesFeed $feed): View
    {
        $counts = $search->groupCounts(['active' => true]);

        $tiles = NosologyGroup::query()->roots()->where('show_on_home', true)->ordered()->get()
            ->map(fn (NosologyGroup $g) => [
                'slug' => $g->slug,
                'name' => $g->short_name && mb_strlen($g->name) > 28 ? $g->short_name : $g->name,
                'hint' => IcdLabel::forPrefixes($g->icd_prefixes ?? []) ?: (string) $g->description,
                'count' => $counts[$g->slug] ?? 0,
            ]);

        return view('home', [
            'tiles' => $tiles,
            'updates' => $feed->events(30, kind: 'protocols')->take(5),
            'calculators' => Calculators::all(),
            'protocolCount' => Protocol::query()->where('status', ProtocolStatus::Active->value)->count(),
            'lastCheck' => Source::query()->max('last_success_at') ?? Protocol::query()->max('last_checked_at'),
        ]);
    }
}
