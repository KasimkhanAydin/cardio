<?php

namespace App\Scraping\Parsers;

/**
 * Текст из PDF (pdftotext/OCR) → текстовый формат сайта с разделами.
 *
 * PDF отдаёт строки, разрезанные по ширине страницы. Склеиваем их в абзацы,
 * короткие строки ЗАГЛАВНЫМИ буквами и «1. РАЗДЕЛ» делаем заголовками, маркеры — пунктами.
 */
final class PlainText
{
    public static function fromPdfText(string $raw): string
    {
        $raw = str_replace(["\r\n", "\r", "\f"], ["\n", "\n", "\n"], $raw);
        $out = [];
        $paragraph = '';

        $flush = function () use (&$paragraph, &$out): void {
            if (trim($paragraph) !== '') {
                $out[] = '';
                $out[] = trim($paragraph);
            }
            $paragraph = '';
        };

        foreach (explode("\n", $raw) as $line) {
            $line = ProtocolTitle::squash($line);

            if ($line === '' || preg_match('/^\d{1,3}$/u', $line)) { // пустая строка или номер страницы
                $flush();

                continue;
            }

            if (self::looksLikeHeading($line)) {
                $flush();
                $out[] = '';
                $out[] = '## '.ProtocolTitle::sentenceCase(rtrim($line, ':'));

                continue;
            }

            if (preg_match('/^[•●▪◦·\-–—]\s*(.+)$/u', $line, $m)) {
                $flush();
                $out[] = '- '.$m[1];

                continue;
            }

            // Перенос слова через дефис в конце строки: «кардио-\nлогия».
            if (preg_match('/\p{L}-$/u', $paragraph)) {
                $paragraph = mb_substr($paragraph, 0, -1).$line;
            } else {
                $paragraph .= ($paragraph === '' ? '' : ' ').$line;
            }

            // Строка закончилась точкой и короче полной ширины — скорее всего конец абзаца.
            if (preg_match('/[.:;!?]$/u', $line) && mb_strlen($line) < 70) {
                $flush();
            }
        }
        $flush();

        return self::tidy(implode("\n", $out));
    }

    /** Короткая строка ЗАГЛАВНЫМИ буквами или «1. ВВОДНАЯ ЧАСТЬ» — заголовок раздела. */
    public static function looksLikeHeading(string $line): bool
    {
        $line = trim($line);
        $len = mb_strlen($line);
        if ($len < 4 || $len > 120) {
            return false;
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $line);
        if (mb_strlen($letters) < 4) {
            return false;
        }
        $upper = preg_replace('/[^\p{Lu}]/u', '', $letters);
        if (mb_strlen($upper) / mb_strlen($letters) < 0.85) {
            return false;
        }

        // Обрывки таблиц: «ДОМП, РГП «НЦАГП»,» или «МЗ РК» — не заголовки.
        if (preg_match('/[,;]$/u', $line)) {
            return false;
        }

        return (bool) preg_match('/\p{L}{6,}/u', $line);
    }

    /** Убирает лишние пустые строки и пустые разделы. */
    public static function tidy(string $text): string
    {
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        // раздел, за которым сразу идёт следующий раздел, — убираем пустой
        $text = trim(preg_replace("/^## [^\n]*\n+(?=## )/m", '', $text));

        // Текст до первого заголовка — шапка документа.
        if ($text !== '' && ! str_starts_with($text, '## ')) {
            $text = "## Общая информация\n".$text;
        }

        return $text;
    }
}
