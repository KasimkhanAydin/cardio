<?php

namespace Tests\Unit;

use App\Support\TitleNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TitleNormalizerTest extends TestCase
{
    public static function titles(): array
    {
        return [
            'знаки и пробелы' => ['ИБС. Стабильная стенокардия напряжения', '  ибс: стабильная  стенокардия напряжения '],
            'кавычки и ё' => ['«Острый коронарный синдром без подъёма сегмента ST»', 'острый коронарный синдром без подъема сегмента st'],
            'латинская C в русском слове' => ['Cтенокардия', 'стенокардия'],
            'тире и скобки' => ['Катетерная аблация (ФП) — 2025', 'катетерная аблация фп 2025'],
        ];
    }

    #[DataProvider('titles')]
    public function test_equivalent_titles_normalize_to_the_same_string(string $a, string $b): void
    {
        $this->assertSame(TitleNormalizer::normalize($b), TitleNormalizer::normalize($a));
    }

    public function test_latin_words_are_left_as_is(): void
    {
        $this->assertSame('lvad rvad bivad', TitleNormalizer::normalize('LVAD/RVAD/BiVAD'));
    }
}
