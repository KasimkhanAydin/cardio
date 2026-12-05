<?php

namespace App\Http\Controllers;

use App\Enums\ProtocolStatus;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $activeOnly = $request->boolean('active', true);

        $protocols = Protocol::query()
            ->when($activeOnly, fn ($q) => $q->where('status', ProtocolStatus::Active->value))
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'type', 'year', 'status', 'nosology_group_id'])
            ->groupBy('nosology_group_id');

        $groups = NosologyGroup::query()->roots()->ordered()
            ->with(['children' => fn ($q) => $q->ordered()])
            ->get()
            ->map(function (NosologyGroup $root) use ($protocols) {
                $subs = $root->children->map(fn (NosologyGroup $child) => [
                    'group' => $child,
                    'protocols' => $protocols->get($child->id, collect()),
                ])->filter(fn (array $s) => $s['protocols']->isNotEmpty())->values();

                $own = $protocols->get($root->id, collect());
                if ($own->isNotEmpty()) {
                    $subs->push(['group' => null, 'protocols' => $own]);
                }

                return [
                    'group' => $root,
                    'subs' => $subs,
                    'count' => $subs->sum(fn (array $s) => $s['protocols']->count()),
                ];
            });

        return view('catalog', [
            'groups' => $groups,
            'activeOnly' => $activeOnly,
            'total' => $groups->sum('count'),
            'open' => $request->query('group'),
        ]);
    }
}
