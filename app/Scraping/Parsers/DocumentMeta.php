<?php

namespace App\Scraping\Parsers;

/**
 * Достаёт из текста протокола дату одобрения ОКК, номер протокола заседания, год и категорию пациентов.
 *
 * «Одобрено Объединенной комиссией по качеству медицинских услуг ... от «23» июня 2016 года Протокол №5»
 */
final class DocumentMeta
{
    private const MONTHS = [
        'января' => 1, 'февраля' => 2, 'марта' => 3, 'апреля' => 4, 'мая' => 5, 'июня' => 6,
        'июля' => 7, 'августа' => 8, 'сентября' => 9, 'октября' => 10, 'ноября' => 11, 'декабря' => 12,
    ];

    /**
     * @return array{approved_at: ?string, okk_number: ?string, year: ?int, age_group: ?string}
     */
    public static function fromText(string $text): array
    {
        $text = ProtocolTitle::squash($text);
        $head = mb_substr($text, 0, 4000);

        $approvedAt = null;
        $okk = null;
        // «Одобрено Объединенной комиссией…» или «Рекомендовано Экспертным советом…»
        $pos = mb_stripos($head, 'одобрен');
        if ($pos === false) {
            $pos = mb_stripos($head, 'рекомендован');
        }
        if ($pos !== false) {
            $block = mb_substr($head, $pos, 500);
            $approvedAt = self::date($block);
            if (preg_match('/протокол\s*(?:заседания\s*)?№\s*(\d+[\d\-\/]*)/iu', $block, $m)) {
                $okk = $m[1];
            }
        }

        $year = $approvedAt ? (int) substr($approvedAt, 0, 4) : null;
        // «Дата пересмотра протокола: 2013 года (пересмотрен в 2016 г.)» — берём самый поздний год пересмотра.
        if (preg_match('/дата\s+(?:разработки|пересмотра)[^.]{0,120}/iu', $head, $m)) {
            preg_match_all('/\b(19\d{2}|20\d{2})\b/u', $m[0], $years);
            if ($years[1]) {
                $year = max($year ?? 0, ...array_map('intval', $years[1]));
            }
        }

        $age = null;
        if (preg_match('/категори[яи]\s+пациентов\s*:?\s*([^.]{0,80})/iu', $head, $m)) {
            $c = mb_strtolower($m[1]);
            $child = str_contains($c, 'дет') || str_contains($c, 'новорожд');
            $adult = str_contains($c, 'взросл');
            $age = $child && $adult ? 'all' : ($child ? 'child' : ($adult ? 'adult' : null));
        }

        return ['approved_at' => $approvedAt, 'okk_number' => $okk, 'year' => $year, 'age_group' => $age];
    }

    /** Первая дата вида «23» июня 2016 года / 22 сентября 2011 г. → Y-m-d. */
    public static function date(string $text): ?string
    {
        if (preg_match('/«?\s*(\d{1,2})\s*»?\s+(января|февраля|марта|апреля|мая|июня|июля|августа|сентября|октября|ноября|декабря)\s+(\d{4})/iu', $text, $m)) {
            $month = self::MONTHS[mb_strtolower($m[2])];
            $day = (int) $m[1];
            if ($day >= 1 && $day <= 31) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], $month, $day);
            }
        }
        if (preg_match('/\b(\d{2})\.(\d{2})\.(\d{4})\b/u', $text, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return null;
    }
}
