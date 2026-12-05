<?php

namespace App\Http\Controllers;

use App\Support\Calculators;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    public function index(): View
    {
        return view('calculators.index', ['calculators' => Calculators::all()]);
    }

    public function show(string $slug): View
    {
        $all = Calculators::all();
        abort_unless(isset($all[$slug]), 404);

        return view('calculators.show', [
            'slug' => $slug,
            'calc' => $all[$slug],
            'calculators' => $all,
        ]);
    }
}
