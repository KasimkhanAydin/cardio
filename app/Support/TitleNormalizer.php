<?php

namespace App\Support;

/**
 * Приводит название протокола/акта к виду для сравнения:
 * нижний регистр, «ё» → «е», латинские буквы-двойники внутри русских слов → кириллица,
 * без кавычек, тире и знаков препинания.
 *
 * Нужен, чтобы понять, что «ИБС. Стабильная стенокардия напряжения» с одного сайта
 * и «ИБС: стабильная стенокардия  напряжения» с другого — один и тот же протокол.
 */
final class TitleNormalizer
{
    /** Латинские буквы, которые на вид не отличаются от кириллических. */
    private const LATIN_TO_CYRILLIC = [
        'a' => 'а', 'c' => 'с', 'e' => 'е', 'o' => 'о', 'p' => 'р',
        'x' => 'х', 'y' => 'у', 'k' => 'к', 'm' => 'м', 't' => 'т',
        'h' => 'н', 'b' => 'в',
    ];

    public static function normalize(string $title): string
    {
        $s = mb_strtolower($title, 'UTF-8');
        $s = str_replace('ё', 'е', $s);

        // Внутри слов, где есть кириллица, заменяем латинские двойники (частая опечатка в PDF).
        $s = preg_replace_callback('/[\p{L}]+/u', static function (array $m): string {
            $word = $m[0];
            if (! preg_match('/\p{Cyrillic}/u', $word)) {
                return $word;
            }

            return strtr($word, self::LATIN_TO_CYRILLIC);
        }, $s);

        // Всё, что не буква и не цифра, — в пробел.
        $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }
}
