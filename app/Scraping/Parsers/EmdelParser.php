<?php

namespace App\Scraping\Parsers;

/**
 * emdel.kz: открытый API, которым пользуется сам сайт.
 *   список:   GET api.emdel.kz/api/v1/public/protocols?specialty=Кардиология&page=N
 *             → {data: [{slug, title, year, icd10[], specialties[], version, sourceUrl}], pagination: {page, pages, total}}
 *   протокол: GET api.emdel.kz/api/v1/public/protocols/{slug}
 *             → {title, year, icd10[], archived, sections: [{title, text}], version, ...}
 */
final class EmdelParser
{
    /** Служебные разделы карточки, которые не относятся к тексту протокола. */
    private const SKIP_SECTIONS = ['информация', 'прикреплённые файлы', 'прикрепленные файлы', 'внимание!', 'внимание'];

    /**
     * @return array{items: list<array{slug: string, title: string, year: ?int, icd: list<string>, version: ?string}>, page: int, pages: int}
     */
    public static function list(array $json): array
    {
        $items = [];
        foreach ($json['data'] ?? [] as $row) {
            if (empty($row['slug']) || empty($row['title'])) {
                continue;
            }
            $items[] = [
                'slug' => (string) $row['slug'],
                'title' => ProtocolTitle::squash((string) $row['title']),
                'year' => isset($row['year']) ? (int) $row['year'] : null,
                'icd' => array_values(array_filter(array_map('strval', $row['icd10'] ?? []))),
                'version' => isset($row['version']) ? (string) $row['version'] : null,
            ];
        }

        return [
            'items' => $items,
            'page' => (int) ($json['pagination']['page'] ?? 1),
            'pages' => (int) ($json['pagination']['pages'] ?? 1),
        ];
    }

    /**
     * @return array{title: string, year: ?int, icd: list<string>, archived: bool, text: string, version: ?string, origin_url: ?string}
     */
    public static function document(array $json): array
    {
        $parts = [];
        foreach ($json['sections'] ?? [] as $section) {
            $title = ProtocolTitle::squash((string) ($section['title'] ?? ''));
            if ($title === '' || in_array(mb_strtolower($title), self::SKIP_SECTIONS, true)) {
                continue;
            }
            $body = ProtocolTitle::squash((string) ($section['text'] ?? ''));
            // Текст раздела начинается с повтора его названия: «Классификация Классификация HELLP…».
            if (mb_stripos($body, $title) === 0) {
                $body = trim(mb_substr($body, mb_strlen($title)));
            }
            if ($body !== '') {
                $parts[] = '## '.$title."\n".$body;
            }
        }

        return [
            'title' => ProtocolTitle::squash((string) ($json['title'] ?? '')),
            'year' => isset($json['year']) ? (int) $json['year'] : null,
            'icd' => array_values(array_filter(array_map('strval', $json['icd10'] ?? []))),
            'archived' => (bool) (($json['archived'] ?? false) || ($json['is_archive'] ?? false)),
            'text' => implode("\n\n", $parts),
            'version' => isset($json['version']) ? (string) $json['version'] : null,
            'origin_url' => $json['sourceUrl'] ?? $json['source_url'] ?? null,
        ];
    }
}
