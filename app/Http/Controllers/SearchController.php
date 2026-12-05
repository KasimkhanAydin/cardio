<?php

namespace App\Http\Controllers;

use App\Enums\LegalActType;
use App\Enums\ProtocolType;
use App\Models\NosologyGroup;
use App\Services\ProtocolSearch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request, ProtocolSearch $search): View
    {
        $roots = NosologyGroup::query()->roots()->ordered()->get();

        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'tab' => ['nullable', Rule::in(['protocols', 'npa'])],
            'groups' => ['nullable', 'array'],
            'groups.*' => ['string', Rule::in($roots->pluck('slug')->all())],
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::in(['diagnosis_treatment', 'intervention', 'rehabilitation'])],
            'age' => ['nullable', Rule::in(['adult', 'child'])],
            'year' => ['nullable', 'string', 'max:10'],
            'active' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['relevance', 'new', 'title'])],
            'act_type' => ['nullable', Rule::in(array_column(LegalActType::cases(), 'value'))],
            'status' => ['nullable', Rule::in(['active', 'all', 'expired'])],
        ]);

        $filters = [
            'q' => trim($data['q'] ?? ''),
            'groups' => $data['groups'] ?? [],
            'types' => $data['types'] ?? [],
            'age' => $data['age'] ?? '',
            'year' => $data['year'] ?? '',
            'active' => (bool) ($data['active'] ?? false),
            'sort' => $data['sort'] ?? 'relevance',
        ];
        $actFilters = [
            'q' => $filters['q'],
            'act_type' => $data['act_type'] ?? '',
            'status' => $data['status'] ?? 'active',
        ];
        $tab = $data['tab'] ?? 'protocols';

        $year = (int) now()->year;

        return view('search', [
            'q' => $filters['q'],
            'tab' => $tab,
            'filters' => $filters,
            'actFilters' => $actFilters,
            'meaning' => $search->interpret($filters['q']),
            'protocols' => $tab === 'protocols' ? $search->protocols($filters) : null,
            'acts' => $tab === 'npa' ? $search->legalActs($actFilters) : null,
            'protocolTotal' => $search->countProtocols($filters),
            'actTotal' => $search->countLegalActs($actFilters),
            'groupCounts' => $search->groupCounts($filters),
            'roots' => $roots,
            'types' => collect([ProtocolType::DiagnosisTreatment, ProtocolType::Intervention, ProtocolType::Rehabilitation]),
            'years' => [(string) $year, (string) ($year - 1), (string) ($year - 2)],
            'suggestions' => $filters['q'] !== '' ? $search->suggestions($filters['q']) : collect(),
            'fullText' => $search->lastUsedMeili(), // вычисляется после 'protocols' выше
        ]);
    }
}
