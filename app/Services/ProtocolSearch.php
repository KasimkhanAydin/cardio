<?php

namespace App\Services;

use App\Enums\LegalActStatus;
use App\Enums\ProtocolStatus;
use App\Models\LegalAct;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\SearchSynonym;
use App\Search\Meilisearch;
use App\Support\IcdCodeExtractor;
use App\Support\TitleNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Pagination\Paginator as PaginatorState;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Поиск протоколов и НПА.
 *
 * Протоколы с текстом запроса ищутся в Meilisearch: по названию, кодам МКБ и всему тексту,
 * с исправлением опечаток и синонимами (ФП → фибрилляция предсердий). Если Meilisearch
 * выключен или не ответил — поиск по базе данных: слова названия в любом порядке, синонимы, коды МКБ.
 * Фильтры (нозология, тип, возраст, год, статус) одинаковые в обоих случаях.
 */
class ProtocolSearch
{
    public const PER_PAGE = 20;

    /** Последний ответ Meilisearch по тем же фильтрам — чтобы не спрашивать дважды за одну страницу. */
    private array $meiliCache = [];

    /** Последний вызов protocols() действительно искал в Meilisearch (а не откатился на базу). */
    private bool $lastUsedMeili = false;

    public function lastUsedMeili(): bool
    {
        return $this->lastUsedMeili;
    }

    public function __construct(private Meilisearch $meili) {}

    /** Ищем ли этот запрос в Meilisearch. */
    public function usesMeili(array $filters): bool
    {
        return trim((string) ($filters['q'] ?? '')) !== '' && $this->meili->available();
    }

    /**
     * @return array{hits: list<array>, total: int, facets: array<string, int>}|null  null — Meilisearch не ответил
     */
    private function meiliSearch(array $filters, int $page, int $perPage, bool $withFacets = false): ?array
    {
        $key = md5(serialize([$filters, $page, $perPage, $withFacets]));
        if (array_key_exists($key, $this->meiliCache)) {
            return $this->meiliCache[$key];
        }

        $params = [
            'q' => $this->meiliQuery((string) $filters['q']),
            'page' => $page,
            'hitsPerPage' => $perPage,
            'filter' => $this->meiliFilter($filters),
            'attributesToRetrieve' => ['id'],
            'attributesToCrop' => ['text:28'],
            'cropMarker' => '…',
            'attributesToHighlight' => ['text'],
            'highlightPreTag' => '⟦',
            'highlightPostTag' => '⟧',
        ];
        match ($filters['sort'] ?? 'relevance') {
            'new' => $params['sort'] = ['year:desc'],
            'title' => $params['sort'] = ['title:asc'],
            default => null,
        };
        if ($withFacets) {
            $params['facets'] = ['root_group'];
        }

        try {
            $r = $this->meili->search($params);
            $result = [
                'hits' => $r['hits'] ?? [],
                'total' => (int) ($r['totalHits'] ?? count($r['hits'] ?? [])),
                'facets' => $r['facetDistribution']['root_group'] ?? [],
            ];
        } catch (Throwable $e) {
            Log::warning('Meilisearch не ответил, ищем по базе: '.$e->getMessage());
            $result = null;
        }

        return $this->meiliCache[$key] = $result;
    }

    /** «І48» с казахской «І» → «I48», чтобы совпало с кодами в индексе. */
    private function meiliQuery(string $q): string
    {
        $q = trim($q);
        $codes = IcdCodeExtractor::extract(mb_strtoupper($q));

        return count($codes) === 1 && preg_match('/^\S+$/u', $q) ? $codes[0] : $q;
    }

    /** @return list<string|list<string>> фильтры Meilisearch: элементы через И, вложенный список — через ИЛИ */
    private function meiliFilter(array $f): array
    {
        $quote = fn (string $v) => '"'.str_replace('"', '', $v).'"';
        $filter = [];

        if (! empty($f['groups'])) {
            $filter[] = array_map(fn ($g) => 'root_group = '.$quote($g), $f['groups']);
        }
        if (! empty($f['types'])) {
            $filter[] = array_map(fn ($t) => 'type = '.$quote($t), $f['types']);
        }
        if (! empty($f['age'])) {
            $filter[] = array_map(fn ($a) => 'age_group = '.$quote($a), [$f['age'], 'all', 'unknown']);
        }
        $year = (string) ($f['year'] ?? '');
        if ($year === 'older') {
            $filter[] = 'year < '.((int) now()->year - 2);
        } elseif (ctype_digit($year)) {
            $filter[] = 'year = '.(int) $year;
        }
        if (! empty($f['active'])) {
            $filter[] = 'status = "'.ProtocolStatus::Active->value.'"';
        }

        return $filter;
    }

    /**
     * Результат Meilisearch → страница моделей в том же порядке, с фрагментом текста.
     */
    private function meiliPage(array $result, array $filters): LengthAwarePaginator
    {
        $ids = array_column($result['hits'], 'id');
        $snippets = [];
        foreach ($result['hits'] as $hit) {
            $text = $hit['_formatted']['text'] ?? '';
            if (str_contains($text, '⟦')) {
                $snippets[$hit['id']] = $text;
            }
        }

        $models = Protocol::query()
            ->whereIn('id', $ids)
            ->with(['icdCodes', 'currentVersion.source', 'nosologyGroup', 'supersededBy'])
            ->get()
            ->sortBy(fn (Protocol $p) => array_search($p->id, $ids, true))
            ->each(fn (Protocol $p) => $p->setAttribute('search_snippet', $snippets[$p->id] ?? null))
            ->values();

        $page = PaginatorState::resolveCurrentPage();

        return (new Paginator($models, $result['total'], self::PER_PAGE, $page, [
            'path' => PaginatorState::resolveCurrentPath(),
        ]))->withQueryString();
    }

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
        $this->lastUsedMeili = false;
        if ($this->usesMeili($filters)) {
            $result = $this->meiliSearch($filters, PaginatorState::resolveCurrentPage(), self::PER_PAGE);
            if ($result !== null) {
                $this->lastUsedMeili = true;

                return $this->meiliPage($result, $filters);
            }
        }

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
        if ($this->usesMeili($filters)) {
            $result = $this->meiliSearch($filters, PaginatorState::resolveCurrentPage(), self::PER_PAGE);
            if ($result !== null) {
                return $result['total'];
            }
        }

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

        if ($this->usesMeili($filters)) {
            $result = $this->meiliSearch($filters, 1, 0, withFacets: true);
            if ($result !== null) {
                return array_map('intval', $result['facets']);
            }
        }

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
