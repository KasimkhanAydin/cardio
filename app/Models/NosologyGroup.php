<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Группа или подгруппа нозологий в каталоге (ИБС/ОКС → ОКС, стабильная ИБС).
 */
class NosologyGroup extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'icd_prefixes' => 'array',
            'keywords' => 'array',
            'sort' => 'integer',
            'show_on_home' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function protocols(): HasMany
    {
        return $this->hasMany(Protocol::class);
    }

    public function scopeRoots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /** Порядок для вывода. Отдельно от фильтров, чтобы не мешать count() в PostgreSQL. */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('name');
    }

    /**
     * Насколько точно код МКБ подходит группе: длина самого длинного совпавшего префикса, 0 — не подходит.
     * Так «I20.0» попадёт в подгруппу ОКС (префикс I20.0), а не в стабильную ИБС (префикс I20).
     */
    public function icdMatchLength(string $code): int
    {
        $best = 0;
        foreach ($this->icd_prefixes ?? [] as $prefix) {
            if (str_starts_with($code, $prefix) && strlen($prefix) > $best) {
                $best = strlen($prefix);
            }
        }

        return $best;
    }

    /**
     * Самая подходящая группа для кода МКБ среди переданных.
     * При одинаковой длине префикса выигрывает подгруппа (I48 → «ФП/ТП», а не «Аритмии»).
     *
     * @param  iterable<self>  $groups
     */
    public static function bestMatchForIcd(iterable $groups, string $code): ?self
    {
        $best = null;
        $bestLength = 0;

        foreach ($groups as $group) {
            $length = $group->icdMatchLength($code);
            if ($length === 0) {
                continue;
            }

            $isDeeperTie = $length === $bestLength && $group->parent_id !== null && $best?->parent_id === null;

            if ($length > $bestLength || $isDeeperTie) {
                $best = $group;
                $bestLength = $length;
            }
        }

        return $best;
    }
}
