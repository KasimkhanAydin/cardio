<?php

namespace App\Scraping\Parsers;

use DOMElement;
use DOMNode;

/**
 * Превращает HTML-содержимое протокола в текстовый формат сайта (см. App\Support\ProtocolText):
 *   ## Раздел, ### Подраздел, - пункт, абзацы через пустую строку.
 *
 * Заголовки: h2–h4, а также короткие абзацы ЗАГЛАВНЫМИ буквами («ДИАГНОСТИКА И ЛЕЧЕНИЕ НА АМБУЛАТОРНОМ УРОВНЕ:»).
 * Таблицы превращаются в пункты «ячейка | ячейка | ячейка».
 */
final class HtmlText
{
    /** @var list<string> */
    private array $lines = [];

    public static function fromNode(DOMNode $root): string
    {
        $self = new self;
        $self->walk($root);

        return PlainText::tidy(implode("\n", $self->lines));
    }

    private function walk(DOMNode $node): void
    {
        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'noscript', 'nav', 'form', 'button', 'svg', 'img', 'iframe'], true)) {
                continue;
            }
            if ($tag === 'h1') {
                continue; // название протокола показываем отдельно
            }
            if (in_array($tag, ['h2', 'h3'], true)) {
                $this->heading(self::text($child), 2);

                continue;
            }
            if (in_array($tag, ['h4', 'h5', 'h6'], true)) {
                $this->heading(self::text($child), 3);

                continue;
            }
            if ($tag === 'table') {
                $this->table($child);

                continue;
            }
            if ($tag === 'li') {
                $text = self::text($child);
                if ($text !== '') {
                    $this->lines[] = '- '.$text;
                }

                continue;
            }
            if ($tag === 'p') {
                $text = self::text($child);
                if ($text === '') {
                    continue;
                }
                if (PlainText::looksLikeHeading($text)) {
                    $this->heading($text, 2);
                } else {
                    $this->lines[] = '';
                    $this->lines[] = $text;
                    $this->lines[] = '';
                }

                continue;
            }

            $this->walk($child); // div, figure, ul, ol, section...
        }
    }

    private function heading(string $text, int $level): void
    {
        $text = rtrim(trim($text), ':');
        if ($text === '') {
            return;
        }
        $this->lines[] = '';
        $this->lines[] = str_repeat('#', $level).' '.ProtocolTitle::sentenceCase($text);
    }

    private function table(DOMElement $table): void
    {
        $this->lines[] = '';
        foreach ($table->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $t = self::text($cell);
                    if ($t !== '') {
                        $cells[] = $t;
                    }
                }
            }
            if ($cells !== []) {
                $this->lines[] = '- '.implode(' | ', $cells);
            }
        }
        $this->lines[] = '';
    }

    public static function text(DOMNode $node): string
    {
        return ProtocolTitle::squash($node->textContent);
    }
}
