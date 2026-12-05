<?php

namespace App\Http\Controllers;

use App\Models\Protocol;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Избранное хранится в браузере (localStorage), без регистрации.
 * Страница запрашивает карточки по списку slug.
 */
class FavoritesController extends Controller
{
    public function index(): View
    {
        return view('favorites');
    }

    public function cards(Request $request): View
    {
        $slugs = collect(explode(',', (string) $request->query('slugs')))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->unique()
            ->take(200)
            ->values();

        $protocols = Protocol::query()
            ->whereIn('slug', $slugs)
            ->with(['icdCodes', 'currentVersion.source', 'supersededBy'])
            ->get()
            ->sortBy(fn (Protocol $p) => $slugs->search($p->slug))
            ->values();

        return view('favorites-cards', ['protocols' => $protocols]);
    }
}
