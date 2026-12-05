<?php

namespace Tests\Unit;

use App\Support\IcdLabel;
use App\Support\Plural;
use App\Support\ProtocolText;
use PHPUnit\Framework\TestCase;

class ProtocolTextTest extends TestCase
{
    public function test_splits_text_into_sections_with_blocks(): void
    {
        $s = ProtocolText::sections("Вводный абзац\nпродолжение.\n\n## Диагностика\nТекст.\n### Обязательные\n- ЭКГ\n- ЭхоКГ\n\nПосле списка.\n## Лечение\n• пункт");

        $this->assertSame(['Текст протокола', 'Диагностика', 'Лечение'], array_column($s, 'title'));
        $this->assertSame([['type' => 'p', 'text' => 'Вводный абзац продолжение.']], $s[0]['blocks']);
        $this->assertSame([
            ['type' => 'p', 'text' => 'Текст.'],
            ['type' => 'h3', 'text' => 'Обязательные'],
            ['type' => 'ul', 'items' => ['ЭКГ', 'ЭхоКГ']],
            ['type' => 'p', 'text' => 'После списка.'],
        ], $s[1]['blocks']);
        $this->assertSame('section-3', $s[2]['id']);
        $this->assertSame([], ProtocolText::sections(''));
    }

    public function test_icd_label_ranges(): void
    {
        $this->assertSame('I20–I25', IcdLabel::forPrefixes(['I20', 'I21', 'I22', 'I23', 'I24', 'I25']));
        $this->assertSame('I05–I08, I34–I38', IcdLabel::forPrefixes(['I05', 'I06', 'I07', 'I08', 'I34', 'I35', 'I36', 'I37', 'I38']));
        $this->assertSame('I21', IcdLabel::forPrefixes(['I20.0', 'I21']));
        $this->assertSame('', IcdLabel::forPrefixes([]));
    }

    public function test_russian_plurals(): void
    {
        $this->assertSame('1 протокол', Plural::protocols(1));
        $this->assertSame('24 протокола', Plural::protocols(24));
        $this->assertSame('11 протоколов', Plural::protocols(11));
        $this->assertSame('112 протоколов', Plural::protocols(112));
    }
}
