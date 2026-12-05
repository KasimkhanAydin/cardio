<?php

namespace App\Scraping\Parsers;

/**
 * Приводит название протокола к виду для сайта и определяет тип протокола.
 *
 * «КЛИНИЧЕСКИЙ ПРОТОКОЛ ДИАГНОСТИКИ И ЛЕЧЕНИЯ: СТЕНОЗ АОРТАЛЬНОГО КЛАПАНА»
 *   → title «Стеноз аортального клапана», type diagnosis_treatment.
 */
final class ProtocolTitle
{
    /** Шапки из названий документов → тип протокола (значения App\Enums\ProtocolType). */
    private const PREFIXES = [
        '/^клинический\s+протокол\s+диагностик[аи]\s+и\s+лечения\s*[:.\-–]?\s*/u' => 'diagnosis_treatment',
        '/^клинический\s+протокол\s+оперативного(\s+и\s+диагностического)?\s+вмешательства\s*[:.\-–]?\s*/u' => 'intervention',
        '/^клинический\s+протокол\s+диагностического\s+вмешательства\s*[:.\-–]?\s*/u' => 'intervention',
        '/^клинический\s+протокол\s+по\s+медицинской\s+реабилитации\s*[:.\-–]?\s*/u' => 'rehabilitation',
        '/^клинический\s+протокол\s*[:.\-–]?\s*/u' => null,
    ];

    /** Начало названия, по которому понятен тип, но которое оставляем в названии. */
    private const KEEP_PREFIX_TYPES = [
        '/^(клиническое\s+руководство|практические\s+рекомендации)/u' => 'guideline',
    ];

    /** Сокращения, которые после перевода в строчные буквы нужно вернуть заглавными. */
    private const KEEP_UPPER = [
        'st', 'ибс', 'окс', 'хсн', 'ксн', 'впс', 'лг', 'лаг', 'тэла', 'экмо', 'мрт', 'кт', 'экг', 'эхокг', 'чкв', 'акш',
        'дмпп', 'дмжп', 'оап', 'фп', 'тп', 'жт', 'сссу', 'пмсп', 'рк', 'мз', 'lvad', 'rvad', 'tavi', 'ii', 'iii', 'iv', 'vi',
        'ia', 'ib', 'ic', 'iia', 'iib', 'iiia', 'iiib', 'а', 'б',
    ];

    /**
     * @return array{title: string, type: string, age_group: ?string}
     */
    public static function parse(string $raw): array
    {
        $title = self::squash($raw);
        $lower = mb_strtolower($title);
        $type = null;

        foreach (self::PREFIXES as $pattern => $prefixType) {
            if (preg_match($pattern, $lower, $m)) {
                $title = trim(mb_substr($title, mb_strlen($m[0])));
                $type = $prefixType;
                break;
            }
        }

        foreach (self::KEEP_PREFIX_TYPES as $pattern => $prefixType) {
            if ($type === null && preg_match($pattern, mb_strtolower($title))) {
                $type = $prefixType;
            }
        }

        $title = self::trimQuotes(trim($title, " \t\n\r\0\x0B.:;,"));
        $title = self::sentenceCase($title);
        $type ??= self::guessType($title);

        return ['title' => $title, 'type' => $type, 'age_group' => self::guessAge($title)];
    }

    public static function guessType(string $title): string
    {
        $t = mb_strtolower($title);

        return match (true) {
            (bool) preg_match('/реабилитац/u', $t) => 'rehabilitation',
            (bool) preg_match('/руководств|рекомендаци/u', $t) => 'guideline',
            (bool) preg_match('/вмешательств|имплантац|аблац|абляц|хирургическ|транскатетер|оксигенац|коронароангиограф|стентирован|шунтирован|окклюзи/u', $t) => 'intervention',
            default => 'diagnosis_treatment',
        };
    }

    public static function guessAge(string $text): ?string
    {
        $t = mb_strtolower($text);
        $child = (bool) preg_match('/(?<!\p{L})у\s+детей(?!\p{L})|\(дети\)|детск|новорожд/u', $t);
        $adult = (bool) preg_match('/у\s+взрослых|\(взрослые\)/u', $t);

        return match (true) {
            $child && $adult => 'all',
            $child => 'child',
            $adult => 'adult',
            default => null,
        };
    }

    /** Снимает кавычки, только если они обрамляют всё название: «"Название"» → «Название». */
    private static function trimQuotes(string $title): string
    {
        $pairs = ['«' => '»', '"' => '"', '“' => '”'];
        foreach ($pairs as $open => $close) {
            if (str_starts_with($title, $open) && str_ends_with($title, $close) && mb_substr_count($title, $open) === 1) {
                return trim(mb_substr($title, 1, -1));
            }
        }

        return $title;
    }

    /** Название ЗАГЛАВНЫМИ буквами → «Как в предложении», с сохранением сокращений. */
    public static function sentenceCase(string $title): string
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $title);
        $upper = preg_replace('/[^\p{Lu}]/u', '', $letters);
        if (mb_strlen($letters) < 6 || mb_strlen($upper) / mb_strlen($letters) < 0.85) {
            return $title; // уже в нормальном регистре
        }

        $lower = mb_strtolower($title);
        $lower = preg_replace_callback('/[\p{L}]+/u', function (array $m) {
            return in_array($m[0], self::KEEP_UPPER, true) && mb_strlen($m[0]) > 1 ? mb_strtoupper($m[0]) : $m[0];
        }, $lower);

        // Заглавная буква в начале и после открывающей кавычки «.
        $lower = preg_replace_callback('/(^|«|\.\s)(\p{L})/u', fn (array $m) => $m[1].mb_strtoupper($m[2]), $lower);

        return $lower;
    }

    public static function squash(string $s): string
    {
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = str_replace(["\u{00A0}", "\u{200B}", "\u{00AD}"], [' ', '', ''], $s);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }
}
