<?php

namespace App\Support;

/**
 * Список шкал и калькуляторов. Сама логика расчёта — в public/js/app.js,
 * разметка — в resources/views/calculators/{slug}.blade.php.
 *
 * Перед запуском в работу формулы и пороги должен проверить врач.
 */
final class Calculators
{
    /**
     * @return array<string, array{name: string, short: string, description: string, ready: bool, source: string}>
     */
    public static function all(): array
    {
        return [
            'cha2ds2-vasc' => [
                'name' => 'CHA₂DS₂-VASc',
                'short' => 'Риск инсульта при ФП',
                'description' => 'Оценка риска инсульта и системных тромбоэмболий у пациентов с фибрилляцией предсердий без механических протезов клапанов и умеренного или тяжёлого митрального стеноза.',
                'ready' => true,
                'source' => 'Lip G.Y.H. et al. Chest. 2010;137(2):263–272',
            ],
            'has-bled' => [
                'name' => 'HAS-BLED',
                'short' => 'Риск кровотечения',
                'description' => 'Оценка риска крупного кровотечения в течение года у пациентов с фибрилляцией предсердий, получающих антикоагулянты.',
                'ready' => true,
                'source' => 'Pisters R. et al. Chest. 2010;138(5):1093–1100',
            ],
            'ckd-epi' => [
                'name' => 'СКФ (CKD-EPI)',
                'short' => 'Функция почек',
                'description' => 'Расчётная скорость клубочковой фильтрации по уравнению CKD-EPI 2021 (без поправки на расу) — для оценки функции почек и коррекции доз.',
                'ready' => true,
                'source' => 'Inker L.A. et al. N Engl J Med. 2021;385:1737–1749',
            ],
            'grace' => [
                'name' => 'GRACE',
                'short' => 'Прогноз при ОКС',
                'description' => 'Оценка риска смерти при остром коронарном синдроме.',
                'ready' => false,
                'source' => 'Fox K.A.A. et al. BMJ. 2006;333:1091',
            ],
        ];
    }

    /** Какие калькуляторы показывать на странице протокола по группе нозологий. */
    public static function forGroup(?string $groupSlug): array
    {
        $map = [
            'af' => ['cha2ds2-vasc', 'has-bled', 'ckd-epi'],
            'arrhythmias' => ['cha2ds2-vasc', 'has-bled'],
            'oks' => ['grace', 'ckd-epi'],
            'ibs-oks' => ['grace', 'ckd-epi'],
            'stable-cad' => ['ckd-epi'],
            'heart-failure' => ['ckd-epi'],
            'hypertension' => ['ckd-epi'],
        ];

        $all = self::all();

        return collect($map[$groupSlug] ?? [])
            ->mapWithKeys(fn (string $slug) => [$slug => $all[$slug]])
            ->all();
    }
}
