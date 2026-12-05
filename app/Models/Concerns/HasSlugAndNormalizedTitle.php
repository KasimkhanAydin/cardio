<?php

namespace App\Models\Concerns;

use App\Support\TitleNormalizer;
use Illuminate\Support\Str;

/**
 * Для моделей с полями title, slug, normalized_title:
 * slug создаётся из названия (транслитерация) один раз, normalized_title — при каждом изменении названия.
 */
trait HasSlugAndNormalizedTitle
{
    protected static function bootHasSlugAndNormalizedTitle(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->slug)) {
                $model->slug = static::uniqueSlug((string) $model->title);
            }
        });

        static::saving(function (self $model): void {
            if (blank($model->normalized_title) || $model->isDirty('title')) {
                $model->normalized_title = TitleNormalizer::normalize((string) $model->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 120, ''), '-', 'ru') ?: 'document';
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
