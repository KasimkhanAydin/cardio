<?php

namespace Tests\Unit;

use App\Support\IcdCodeExtractor;
use PHPUnit\Framework\TestCase;

class IcdCodeExtractorTest extends TestCase
{
    private const RANGES = [['I00', 'I59'], ['I70', 'I79'], ['I95', 'I99'], ['Q20', 'Q28'], ['R00', 'R01'], ['Z95', 'Z95']];

    public function test_extracts_codes_including_cyrillic_lookalike_letters(): void
    {
        $text = 'Код(ы) МКБ-10: I48.0, I48.1, І48.2 (казахская І), Q21.1; I20–I25; 2025 г.';

        $this->assertSame(['I48.0', 'I48.1', 'I48.2', 'Q21.1', 'I20', 'I25'], IcdCodeExtractor::extract($text));
    }

    public function test_ignores_things_that_only_look_like_codes(): void
    {
        $this->assertSame(['J18.9'], IcdCodeExtractor::extract('ПАРАГРАФ1 I480 и AB12 нет, а J18.9 есть'));
    }

    public function test_accepts_space_after_letter_i(): void
    {
        $this->assertSame(['I20.0', 'I21.4', 'I21.9'], IcdCodeExtractor::extract('I20.0 Нестабильная стенокардия I21.4 … I 21.9 Острый инфаркт'));
        $this->assertSame([], IcdCodeExtractor::extract('В 20 минут, С 12 лет'));
    }

    public function test_removes_duplicates(): void
    {
        $this->assertSame(['I50'], IcdCodeExtractor::extract('I50, I50; (I50)'));
    }

    public function test_keeps_only_cardiology_codes(): void
    {
        $codes = IcdCodeExtractor::extractCardiology('I21.4, J18.9, I63.5, Q23.0, Z95.0, R00.1, I71.2', self::RANGES);

        $this->assertSame(['I21.4', 'Q23.0', 'Z95.0', 'R00.1', 'I71.2'], $codes);
    }

    public function test_range_borders(): void
    {
        $this->assertTrue(IcdCodeExtractor::isCardiology('I59.9', self::RANGES));
        $this->assertFalse(IcdCodeExtractor::isCardiology('I60', self::RANGES));
        $this->assertTrue(IcdCodeExtractor::isCardiology('Q28', self::RANGES));
        $this->assertFalse(IcdCodeExtractor::isCardiology('Q30', self::RANGES));
    }
}
