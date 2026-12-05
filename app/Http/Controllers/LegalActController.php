<?php

namespace App\Http\Controllers;

use App\Enums\LegalActType;
use App\Services\ProtocolSearch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LegalActController extends Controller
{
    public function index(Request $request, ProtocolSearch $search): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'act_type' => ['nullable', Rule::in(array_column(LegalActType::cases(), 'value'))],
            'status' => ['nullable', Rule::in(['active', 'all', 'expired'])],
        ]);

        $filters = [
            'q' => trim($data['q'] ?? ''),
            'act_type' => $data['act_type'] ?? '',
            'status' => $data['status'] ?? 'active',
        ];

        // Счётчики на чипах типов — по текущему запросу и статусу.
        $typeCounts = collect(LegalActType::cases())->mapWithKeys(fn (LegalActType $t) => [
            $t->value => $search->countLegalActs(['act_type' => $t->value] + $filters),
        ])->filter();

        return view('npa', [
            'filters' => $filters,
            'acts' => $search->legalActs($filters),
            'typeCounts' => $typeCounts,
            'allCount' => $search->countLegalActs(['act_type' => ''] + $filters),
            'hiddenExpired' => $filters['status'] === 'active'
                ? $search->countLegalActs(['status' => 'expired'] + $filters)
                : 0,
        ]);
    }
}
