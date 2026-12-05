<?php

namespace App\Http\Controllers;

use App\Models\Source;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Меню «Ещё» на телефоне. */
    public function more(): View
    {
        return view('pages.more');
    }

    public function sources(): View
    {
        return view('pages.sources', [
            'sources' => Source::query()->with('latestScrapeRun')->orderByDesc('priority')->get(),
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function disclaimer(): View
    {
        return view('pages.disclaimer');
    }
}
