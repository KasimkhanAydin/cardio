<?php

namespace App\Http\Controllers;

use App\Models\NosologyGroup;
use App\Services\UpdatesFeed;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UpdatesController extends Controller
{
    public function __invoke(Request $request, UpdatesFeed $feed): View
    {
        $roots = NosologyGroup::query()->roots()->ordered()->get();

        $data = $request->validate([
            'group' => ['nullable', Rule::in($roots->pluck('slug')->all())],
            'kind' => ['nullable', Rule::in(['all', 'protocols', 'npa'])],
        ]);

        $group = $data['group'] ?? null;
        $kind = $data['kind'] ?? 'all';

        $days = $feed->events(30, $group, $kind)
            ->groupBy(fn (array $e) => $e['date']->copy()->timezone(config('cardio.display_timezone'))->toDateString());

        return view('updates', [
            'days' => $days,
            'roots' => $roots,
            'group' => $group,
            'kind' => $kind,
        ]);
    }
}
