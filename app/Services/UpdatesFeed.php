<?php

namespace App\Services;

use App\Enums\LegalActStatus;
use App\Enums\ProtocolStatus;
use App\Models\LegalAct;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\ProtocolVersion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Лента изменений: новые и обновлённые протоколы, устаревшие протоколы, изменения НПА.
 * Строится из дат в базе, отдельной таблицы событий не нужно.
 */
class UpdatesFeed
{
    public const BADGES = [
        'new' => 'Новый',
        'updated' => 'Обновлён',
        'outdated' => 'Устарел',
        'amended' => 'Изменён',
        'expired' => 'Утратил силу',
    ];

    /**
     * @param  string|null  $root  slug корневой группы нозологий
     * @param  string  $kind  all | protocols | npa
     * @return Collection<int, array{date: Carbon, badge: string, kind: string, title: string, group: ?string, what: string, url: string}>
     */
    public function events(int $days = 30, ?string $root = null, string $kind = 'all'): Collection
    {
        $since = now()->subDays($days);
        $events = collect();

        if ($kind !== 'npa') {
            $events = $events->merge($this->protocolEvents($since, $root));
        }
        if ($kind !== 'protocols' && $root === null) {
            $events = $events->merge($this->legalActEvents($since));
        }

        return $events->sortByDesc(fn (array $e) => $e['date']->getTimestamp())->values();
    }

    private function protocolEvents(Carbon $since, ?string $root): Collection
    {
        $groupIds = null;
        if ($root !== null) {
            $rootGroup = NosologyGroup::query()->where('slug', $root)->first();
            $groupIds = $rootGroup
                ? NosologyGroup::query()->where('parent_id', $rootGroup->id)->pluck('id')->push($rootGroup->id)
                : collect([0]);
        }

        // Когда у каждого протокола появилась самая первая версия — чтобы отличить «новый» от «обновлён».
        $firstSeen = ProtocolVersion::query()
            ->selectRaw('protocol_id, min(fetched_at) as first_fetched')
            ->groupBy('protocol_id')
            ->toBase()
            ->get()
            ->pluck('first_fetched', 'protocol_id');

        $versions = ProtocolVersion::query()
            ->where('fetched_at', '>=', $since)
            ->whereHas('protocol', fn ($q) => $q
                ->where('status', ProtocolStatus::Active->value)
                ->when($groupIds !== null, fn ($q) => $q->whereIn('nosology_group_id', $groupIds)))
            ->with(['protocol.nosologyGroup.parent', 'source'])
            ->orderByDesc('fetched_at')
            ->get()
            ->unique('protocol_id'); // по протоколу — только последнее событие

        $events = $versions->map(function (ProtocolVersion $v) use ($firstSeen) {
            $first = isset($firstSeen[$v->protocol_id]) ? Carbon::parse($firstSeen[$v->protocol_id]) : $v->fetched_at;
            $isNew = $first->getTimestamp() === $v->fetched_at->getTimestamp();

            return [
                'date' => $v->fetched_at,
                'badge' => $isNew ? 'new' : 'updated',
                'kind' => 'Протокол',
                'title' => $v->protocol->title,
                'group' => $this->groupName($v->protocol->nosologyGroup),
                'what' => ($isNew ? 'Появился в источнике ' : 'Новая редакция в источнике ').$v->source->name.($v->year ? ' · '.$v->year : ''),
                'url' => route('protocols.show', $v->protocol),
            ];
        });

        $outdated = Protocol::query()
            ->where('status', ProtocolStatus::Outdated->value)
            ->where('updated_at', '>=', $since)
            ->when($groupIds !== null, fn ($q) => $q->whereIn('nosology_group_id', $groupIds))
            ->with(['nosologyGroup.parent', 'supersededBy'])
            ->get()
            ->map(fn (Protocol $p) => [
                'date' => $p->updated_at,
                'badge' => 'outdated',
                'kind' => 'Протокол',
                'title' => $p->title.($p->year ? ' ('.$p->year.')' : ''),
                'group' => $this->groupName($p->nosologyGroup),
                'what' => $p->supersededBy ? 'Заменён редакцией '.($p->supersededBy->year ?? '') : 'Вышла новая редакция',
                'url' => route('protocols.show', $p),
            ]);

        return $events->concat($outdated);
    }

    private function legalActEvents(Carbon $since): Collection
    {
        return LegalAct::query()
            ->where(fn ($q) => $q
                ->where('first_seen_at', '>=', $since)
                ->orWhere('amended_at', '>=', $since->toDateString())
                ->orWhere(fn ($q) => $q->where('status', LegalActStatus::Expired->value)->where('updated_at', '>=', $since)))
            ->get()
            ->map(function (LegalAct $a) use ($since) {
                [$badge, $date, $what] = match (true) {
                    $a->status === LegalActStatus::Expired => ['expired', $a->updated_at, 'Утратил силу'],
                    $a->amended_at !== null && $a->amended_at->gte($since->copy()->startOfDay()) => ['amended', $a->amended_at, 'Внесены изменения'],
                    default => ['new', $a->first_seen_at ?? $a->created_at, 'Добавлен в справочник'],
                };

                return [
                    'date' => $date,
                    'badge' => $badge,
                    'kind' => 'НПА',
                    'title' => $a->title,
                    'group' => null,
                    'what' => $what,
                    'url' => route('npa.index', ['q' => $a->number ?: $a->title, 'status' => 'all']),
                ];
            });
    }

    private function groupName(?NosologyGroup $group): ?string
    {
        if ($group === null) {
            return null;
        }
        $root = $group->parent ?? $group;

        return $root->short_name ?: $root->name;
    }
}
