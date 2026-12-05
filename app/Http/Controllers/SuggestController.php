<?php

namespace App\Http\Controllers;

use App\Models\Protocol;
use App\Search\Meilisearch;
use App\Support\TitleNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Подсказки под строкой поиска: до 6 протоколов по мере ввода.
 */
class SuggestController extends Controller
{
    public function __invoke(Request $request, Meilisearch $meili): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2 || mb_strlen($q) > 100) {
            return response()->json(['items' => []]);
        }

        $ids = null;
        if ($meili->available()) {
            try {
                $r = $meili->search(['q' => $q, 'limit' => 6, 'attributesToRetrieve' => ['id']]);
                $ids = array_column($r['hits'] ?? [], 'id');
            } catch (Throwable) {
                $ids = null; // ниже — по базе
            }
        }

        $query = Protocol::query()->select(['id', 'title', 'slug', 'year', 'status', 'type']);
        if ($ids !== null) {
            $query->whereIn('id', $ids);
        } else {
            foreach (explode(' ', TitleNormalizer::normalize($q)) as $word) {
                if ($word !== '') {
                    $query->where('normalized_title', 'like', '%'.$word.'%');
                }
            }
            $query->orderByRaw("case when status = 'active' then 0 else 1 end")->orderByDesc('year')->limit(6);
        }

        $items = $query->get()
            ->when($ids !== null, fn ($c) => $c->sortBy(fn (Protocol $p) => array_search($p->id, $ids, true))->values())
            ->map(fn (Protocol $p) => [
                'title' => $p->title,
                'meta' => trim($p->type->shortLabel().($p->year ? ' · '.$p->year : '').($p->isActive() ? '' : ' · '.mb_strtolower($p->status->label()))),
                'url' => route('protocols.show', $p),
            ]);

        return response()->json(['items' => $items->values()]);
    }
}
