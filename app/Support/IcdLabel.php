<?php

namespace App\Support;

/**
 * Короткая подпись кодов МКБ для плитки нозологии: ["I20","I21",...,"I25"] → «I20–I25».
 */
final class IcdLabel
{
    /**
     * @param  list<string>  $prefixes
     */
    public static function forPrefixes(array $prefixes): string
    {
        // Только трёхзначные рубрики (I20), уточнённые коды (I20.0) в подписи не нужны.
        $codes = array_values(array_unique(array_filter($prefixes, fn ($p) => preg_match('/^[A-Z]\d{2}$/', $p))));
        sort($codes);
        if ($codes === []) {
            return '';
        }

        // Склеиваем подряд идущие рубрики одной буквы в диапазоны.
        $ranges = [];
        $start = $prev = $codes[0];
        foreach (array_slice($codes, 1) as $code) {
            $consecutive = $code[0] === $prev[0] && (int) substr($code, 1) === (int) substr($prev, 1) + 1;
            if (! $consecutive) {
                $ranges[] = $start === $prev ? $start : $start.'–'.$prev;
                $start = $code;
            }
            $prev = $code;
        }
        $ranges[] = $start === $prev ? $start : $start.'–'.$prev;

        return implode(', ', $ranges);
    }
}
