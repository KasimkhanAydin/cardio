<?php

namespace App\Support;

/**
 * Русские окончания после чисел: 1 протокол, 2 протокола, 5 протоколов.
 */
final class Plural
{
    /**
     * @param  array{0: string, 1: string, 2: string}  $forms  [одна, две, пять]
     */
    public static function ru(int $n, array $forms, bool $withNumber = true): string
    {
        $m10 = abs($n) % 10;
        $m100 = abs($n) % 100;

        $word = match (true) {
            $m10 === 1 && $m100 !== 11 => $forms[0],
            $m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14) => $forms[1],
            default => $forms[2],
        };

        return $withNumber ? $n.' '.$word : $word;
    }

    public static function protocols(int $n): string
    {
        return self::ru($n, ['протокол', 'протокола', 'протоколов']);
    }
}
