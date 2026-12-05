<?php

namespace App\Services;

use App\Enums\LegalActStatus;
use App\Enums\ProtocolStatus;
use App\Models\LegalAct;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\SearchSynonym;
use App\Support\IcdCodeExtractor;
use App\Support\TitleNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Поиск протоколов и НПА по базе данных.
 *
 * Понимает: слова из названия (в любом порядке), сокращения из словаря синонимов
 * (ФП → фибрилляция предсердий) и коды МКБ-10 (I48, i48.0, І48 с казахской «І»).
 * На этапе 3 текстовая часть переедет в Meilisearch, а фильтры останутся такими же.
 */
class ProtocolSearch
{
    public const PER_PAGE = 20;

    /**
     * Во что раскрывается запрос: сам запрос + синонимы, все в нормализованном виде.
     *
     * @return array{terms: list<string>, expansions: list<string>, icd: ?string}
     */
    public function interpret(string $query): array
    {
        $normalized = TitleNormalizer::normalize($query);
        if ($normalized === '') {
            return ['terms' => [], 'expansions' => [], 'icd' => null];
        }

        $expansions = SearchSynonym::query()->where('term', $normalized)->first()?->synonyms ?? [];
        $terms = array_values(array_unique(array_merge(
            [$normalized],
            array_map(fn (string $s) => TitleNormalizer::normalize($s), $expansions),
        )));

        $codes = IcdCodeExtractor::extract(mb_strtoupper(trim($query)));
        $icd = count($codes) === 1 && preg_match('/^\S+$/u', trim($query)) ? $codes[0] : null;

        return ['terms' => $terms, 'expansions' => $expansions, 'icd' => $icd];
    }

    /**
     * @param  array{q?: string, groups?: list<string>, types?: list<string>, age?: string, year?: string, active?: bool, sort?: string}  $filters
     */
    public function protocols(array $filters): LengthAwarePaginator
    {
        $query = $this->protocolQuery($filters);

        $q = TitleNormalizer::normalize($filters['q'] ?? '');
        match ($filters['sort'] ?? 'relevance') {
            'new' => $query->orderByDesc('year')->orderByDesc('id'),
            'title' => $query->orderBy('title'),
            default => $query
                ->orderByRaw("case when status = 'active' then 0 else 1 end")
                ->when($q !== '', fn (Builder $b) => $b->orderByRaw('case when normalized_title like ? then 0 else 1 end', [$q.'%']))
                ->orderByDesc('year')
                ->orderBy('title'),
        };

        return $query
            ->with(['icdCodes', 'currentVersion.source', 'nosologyGroup', 'supersededBy'])
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** Общее число протоколов по запросу и фильтрам. */
    public function countProtocols(array $filters): int
    {
        return $this->protocolQuery($filters)->count();
    }

    /**
     * Сколько протоколов в каждой корневой группе — для чекбоксов фильтра.
     * Считается по всем фильтрам, кроме самих групп.
     *
     * @return array<string, int> slug корневой группы → количество
     */
    public function groupCounts(array $filters): array
    {
        $filters['groups'] = [];

        $byGroup = $this->protocolQuery($filters)
            ->whereNotNull('nosology_group_id')
            ->selectRaw('nosology_group_id, count(*) as aggregate')
            ->groupBy('nosology_group_id')
            ->toBase()
            ->get()
            ->pluck('aggregate', 'nosology_group_id');

        $groups = NosologyGroup::query()->get(['id', 'slug', 'parent_id'])->keyBy('id');
        $counts = [];
        foreach ($byGroup as $groupId => $count) {
            $group = $groups[$groupId] ?? null;
            if ($group === null) {
                continue;
            }
            $root = $group->parent_id ? ($groups[$group->parent_id] ?? $group) : $group;
            $counts[$root->slug] = ($counts[$root->slug] ?? 0) + (int) $count;
        }

        return $counts;
    }

    /**
     * @param  array{q?: string, act_type?: string, status?: string}  $filters
     */
    public function legalActs(array $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return $this->legalActQuery($filters)
            ->withCount('protocols')
            ->orderByRaw("case when status = 'active' then 0 else 1 end")
            ->orderByDesc('adopted_at')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countLegalActs(array $filters): int
    {
        return $this->legalActQuery($filters)->count();
    }

    private function protocolQuery(array $filters): Builder
    {
        $query = Protocol::query();

        $this->applyText($query, (string) ($filters['q'] ?? ''), withIcd: true);

        if (! empty($filters['groups'])) {
            $roots = NosologyGroup::query()->whereIn('slug', $filters['groups'])->pluck('id');
            $ids = $roots->merge(NosologyGroup::query()->whereIn('parent_id', $roots)->pluck('id'));
            $query->whereIn('nosology_group_id', $ids);
        }

        if (! empty($filters['types'])) {
            $query->whereIn('type', $filters['types']);
        }

        if (! empty($filters['age'])) {
            // «Не указано» и «взрослые и дети» не прячем ни от какого фильтра.
            $query->whereIn('age_group', [$filters['age'], 'all', 'unknown']);
        }

        $year = $filters['year'] ?? '';
        if ($year === 'older') {
            $query->where('year', '<', (int) now()->year - 2);
        } elseif (ctype_digit((string) $year)) {
            $query->where('year', (int) $year);
        }

        if (! empty($filters['active'])) {
            $query->where('status', ProtocolStatus::Active->value);
        }

        return $query;
    }

    private function legalActQuery(array $filters): Builder
    {
        $query = LegalAct::query();

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $query->where(function (Builder $w) use ($q) {
                $this->applyText($w, $q, withIcd: false);
                $w->orWhere('number', 'like', '%'.$q.'%');
            });
        }

        if (! empty($filters['act_type'])) {
            $query->where('act_type', $filters['act_type']);
        }

        match ($filters['status'] ?? 'active') {
            'all' => null,
            'expired' => $query->where('status', LegalActStatus::Expired->value),
            // Статус неизвестен (акт найден на профильном сайте, Әділет ещё не проверял) — тоже показываем.
            default => $query->whereIn('status', [LegalActStatus::Active->value, LegalActStatus::Unknown->value]),
        };

        return $query;
    }

    /**
     * Каждое слово запроса (или синонима) должно встретиться в названии; варианты — через ИЛИ.
     */
    private function applyText(Builder $query, string $raw, bool $withIcd): void
    {
        $meaning = $this->interpret($raw);
        if ($meaning['terms'] === []) {
            return;
        }

        $query->where(function (Builder $w) use ($meaning, $withIcd) {
            foreach ($meaning['terms'] as $term) {
                $w->orWhere(function (Builder $all) use ($term) {
                    foreach (explode(' ', $term) as $word) {
                        $all->where('normalized_title', 'like', '%'.$word.'%');
                    }
                });
            }

            if ($withIcd && $meaning['icd'] !== null) {
                $icd = $meaning['icd'];
                $w->orWhereHas('icdCodes', fn (Builder $c) => $c->where('code', 'like', $icd.'%'));
            }
        });
    }

    /**
     * Подсказки «Возможно, вы искали…»: протоколы, где есть хотя бы одно слово запроса длиннее 3 букв.
     *
     * @return Collection<int, Protocol>
     */
    public function suggestions(string $raw, int $limit = 3): Collection
    {
        $words = array_filter(
            explode(' ', TitleNormalizer::normalize($raw)),
            fn (string $w) => mb_strlen($w) > 3,
        );
        if ($words === []) {
            return collect();
        }

        return Protocol::query()
            ->where(function (Builder $w) use ($words) {
                foreach ($words as $word) {
                    // Первые 4 буквы — ловит опечатки в окончаниях: «фибриляция» → «фибр».
                    $w->orWhere('normalized_title', 'like', '%'.mb_substr($word, 0, 4).'%');
                }
            })
            ->orderByRaw("case when status = 'active' then 0 else 1 end")
            ->orderByDesc('year')
            ->limit($limit)
            ->get();
    }
}
