<?php

namespace App\Support;

/**
 * Находит коды МКБ-10 в тексте протокола и отбирает кардиологические.
 *
 * Учитывает, что в казахстанских документах вместо латинской «I» часто стоит
 * кириллическая «І» (казахская) или другие буквы-двойники.
 */
final class IcdCodeExtractor
{
    /** Кириллические (и греческие) буквы, которые пишут вместо латинских в кодах. */
    private const LOOKALIKES = [
        'І' => 'I', 'Ι' => 'I', 'А' => 'A', 'В' => 'B', 'С' => 'C', 'Е' => 'E',
        'Н' => 'H', 'К' => 'K', 'М' => 'M', 'О' => 'O', 'Р' => 'P', 'Т' => 'T', 'Х' => 'X',
    ];

    /** Буква, (для I/Q — допустим один пробел: «I 21.9»), две цифры, необязательно .цифры. */
    private const PATTERN = '/(?<![\p{L}\p{N}])([A-ZІΙАВСЕНКМОРТХ])(?:(?<=[IІΙQ]) )?(\d{2})(?:\.(\d{1,2}))?(?![\p{N}])/u';

    /**
     * Все коды МКБ-10 из текста, без повторов, в порядке появления.
     *
     * @return list<string> например ['I48', 'I48.0', 'I48.1']
     */
    public static function extract(string $text): array
    {
        if (! preg_match_all(self::PATTERN, $text, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $codes = [];
        foreach ($matches as $m) {
            $letter = self::LOOKALIKES[$m[1]] ?? $m[1];
            $code = $letter.$m[2].(isset($m[3]) && $m[3] !== '' ? '.'.$m[3] : '');
            $codes[$code] = true;
        }

        return array_keys($codes);
    }

    /**
     * Относится ли код к кардиологии по списку диапазонов рубрик.
     *
     * @param  list<array{0: string, 1: string}>  $ranges  например [['I00', 'I59'], ['Q20', 'Q28']]
     */
    public static function isCardiology(string $code, array $ranges): bool
    {
        $category = strtoupper(substr($code, 0, 3)); // I48.0 → I48

        foreach ($ranges as [$from, $to]) {
            if ($category[0] === $from[0] && strcmp($category, $from) >= 0 && strcmp($category, $to) <= 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Только кардиологические коды из текста.
     *
     * @param  list<array{0: string, 1: string}>  $ranges
     * @return list<string>
     */
    public static function extractCardiology(string $text, array $ranges): array
    {
        return array_values(array_filter(
            self::extract($text),
            static fn (string $code): bool => self::isCardiology($code, $ranges),
        ));
    }
}
