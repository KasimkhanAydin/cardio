<?php

namespace App\Support;

/**
 * Разбирает текст протокола на разделы для страницы и оглавления.
 *
 * Формат (его выдаёт разбор PDF на этапе 2 и демо-данные):
 *   ## Заголовок раздела     — новый раздел (попадает в оглавление)
 *   ### Подзаголовок
 *   - пункт списка
 *   пустая строка            — конец абзаца
 *
 * Текст без «##» становится одним разделом «Текст протокола».
 * Ничего не выводится как HTML: всё экранируется в шаблоне.
 */
final class ProtocolText
{
    /**
     * @return list<array{id: string, number: int, num: string, title: string, display: string, blocks: list<array{type: string, text?: string, items?: list<string>}>}>
     */
    public static function sections(?string $text): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        if ($text === '') {
            return [];
        }

        $sections = [];
        $current = null;
        $paragraph = [];
        $list = [];

        $flushParagraph = function () use (&$paragraph, &$current): void {
            if ($paragraph !== []) {
                $current['blocks'][] = ['type' => 'p', 'text' => implode(' ', $paragraph)];
                $paragraph = [];
            }
        };
        $flushList = function () use (&$list, &$current): void {
            if ($list !== []) {
                $current['blocks'][] = ['type' => 'ul', 'items' => $list];
                $list = [];
            }
        };
        $startSection = function (string $title) use (&$sections, &$current): void {
            if ($current !== null) {
                $sections[] = $current;
            }
            $n = count($sections) + 1;
            // Если у раздела в документе свой номер («9. Диагностика», «II. Методы»), показываем его, а не наш.
            [$num, $display] = preg_match('/^((?:\d{1,2}|[IVX]{1,4})(?:\.\d{1,2})?)\.?\s+(.+)$/u', $title, $m)
                ? [$m[1], $m[2]]
                : [(string) $n, $title];
            $current = ['id' => 'section-'.$n, 'number' => $n, 'num' => $num, 'title' => $title, 'display' => $display, 'blocks' => []];
        };

        foreach (explode("\n", $text) as $rawLine) {
            $line = trim($rawLine);

            if (str_starts_with($line, '## ')) {
                if ($current !== null) {
                    $flushParagraph();
                    $flushList();
                }
                $startSection(trim(substr($line, 3)));

                continue;
            }

            if ($current === null) {
                $startSection('Текст протокола');
            }

            if ($line === '') {
                $flushParagraph();
                $flushList();
            } elseif (str_starts_with($line, '### ')) {
                $flushParagraph();
                $flushList();
                $current['blocks'][] = ['type' => 'h3', 'text' => trim(substr($line, 4))];
            } elseif (preg_match('/^[-•–]\s+(.*)$/u', $line, $m)) {
                $flushParagraph();
                $list[] = $m[1];
            } else {
                $flushList();
                $paragraph[] = $line;
            }
        }

        $flushParagraph();
        $flushList();
        $sections[] = $current;

        return $sections;
    }
}
