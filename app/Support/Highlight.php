<?php

namespace App\Support;

/**
 * Фрагмент текста из поиска с отметками ⟦совпадение⟧ → безопасный HTML с <mark>.
 * Сначала экранируем всё, потом подставляем теги — так в фрагмент не попадёт чужая разметка.
 */
final class Highlight
{
    public static function html(?string $fragment): string
    {
        $safe = e(trim((string) $fragment));

        return str_replace(['⟦', '⟧'], ['<mark>', '</mark>'], $safe);
    }
}
