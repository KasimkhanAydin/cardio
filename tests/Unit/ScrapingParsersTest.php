<?php

namespace Tests\Unit;

use App\Scraping\Parsers\DocumentMeta;
use App\Scraping\Parsers\EmdelParser;
use App\Scraping\Parsers\EndovascularParser;
use App\Scraping\Parsers\KazctsParser;
use App\Scraping\Parsers\LegalActMeta;
use App\Scraping\Parsers\PlainText;
use App\Scraping\Parsers\ProtocolTitle;
use App\Support\ProtocolText;
use PHPUnit\Framework\TestCase;

/**
 * Разбор на настоящих страницах источников из папки samples/ (скачаны командой cardio:fetch-samples).
 */
class ScrapingParsersTest extends TestCase
{
    private function sample(string $path): string
    {
        return file_get_contents(dirname(__DIR__, 2).'/samples/'.$path);
    }

    public function test_kazcts_list_splits_protocols_and_orders(): void
    {
        $items = KazctsParser::list($this->sample('kazcts/list-1.html'), 'https://kazcts.kz/ru/npa-kp');

        $this->assertCount(29, $items);
        $this->assertCount(26, array_filter($items, fn ($i) => $i['kind'] === 'protocol'));
        $this->assertSame('https://kazcts.kz/storage/app/media/NPA_KP/647.pdf', $items[1]['url']);
        $this->assertStringStartsWith('https://kazcts.kz/storage/app/media/Klinicheskie%20protokola/', $items[3]['url']);
    }

    public function test_protocol_titles_are_cleaned_and_typed(): void
    {
        $this->assertSame(
            ['title' => 'Стеноз аортального клапана', 'type' => 'diagnosis_treatment', 'age_group' => null],
            ProtocolTitle::parse('КЛИНИЧЕСКИЙ ПРОТОКОЛ ДИАГНОСТИКИ И ЛЕЧЕНИЯ СТЕНОЗ АОРТАЛЬНОГО КЛАПАНА'),
        );
        $this->assertSame('intervention', ProtocolTitle::parse('КЛИНИЧЕСКИЙ ПРОТОКОЛ ОПЕРАТИВНОГО И ДИАГНОСТИЧЕСКОГО ВМЕШАТЕЛЬСТВА: ЭКСТРАКОРПОРАЛЬНАЯ МЕМБРАННАЯ ОКСИГЕНАЦИЯ')['type']);
        $this->assertSame('child', ProtocolTitle::parse('Хирургическое лечение дефекта межжелудочковой перегородки у детей')['age_group']);
        $this->assertSame('Острый коронарный синдром без подъема сегмента ST', ProtocolTitle::parse('ОСТРЫЙ КОРОНАРНЫЙ СИНДРОМ БЕЗ ПОДЪЕМА СЕГМЕНТА ST')['title']);
        $this->assertSame('Профиль «Кардиология (взрослые)»', ProtocolTitle::parse('Профиль «Кардиология (взрослые)»')['title']);
    }

    public function test_endovascular_list_and_page(): void
    {
        $list = EndovascularParser::list($this->sample('endovascular/list-2.html'), 'https://endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/');
        $this->assertCount(6, $list);
        $this->assertStringEndsWith('/', $list[0]['url']);

        $page = EndovascularParser::page(
            $this->sample('endovascular/item-2-ostryj-koronarnyj-sindrom-bez-pod-ema-segmenta-st.html'),
            'https://endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/ostryj-koronarnyj-sindrom-bez-pod-ema-segmenta-st/',
        );

        $this->assertSame('Острый коронарный синдром без подъема сегмента ST', $page['title']);
        $this->assertContains('I21.9', $page['icd']); // в источнике записан как «I 21.9»
        $this->assertStringStartsWith('https://endovascular.kz/images/recomendations/', $page['pdf_url']);
        $this->assertGreaterThan(4, count(ProtocolText::sections($page['text'])));

        $meta = DocumentMeta::fromText($page['text']);
        $this->assertSame('2016-06-23', $meta['approved_at']);
        $this->assertSame('5', $meta['okk_number']);
        $this->assertSame(2016, $meta['year']);
        $this->assertSame('adult', $meta['age_group']);
    }

    public function test_expert_council_header_variant(): void
    {
        $page = EndovascularParser::page($this->sample('endovascular/item-1-ibs-stabilnaya-stenokardiya-napryazheniya.html'), 'https://endovascular.kz/x/');
        $meta = DocumentMeta::fromText($page['text']);

        $this->assertSame('2015-11-30', $meta['approved_at']);
        $this->assertSame('18', $meta['okk_number']);
        $this->assertSame(['I20.8'], $page['icd']);
    }

    public function test_emdel_api_payloads(): void
    {
        $list = EmdelParser::list([
            'data' => [['slug' => 'хсн-1', 'title' => 'Хроническая сердечная недостаточность', 'year' => 2023, 'icd10' => ['I50.0'], 'version' => 'abc']],
            'pagination' => ['page' => 1, 'limit' => 24, 'total' => 1, 'pages' => 1],
        ]);
        $this->assertSame(1, $list['pages']);
        $this->assertSame('хсн-1', $list['items'][0]['slug']);

        $doc = EmdelParser::document([
            'title' => 'ХСН', 'year' => 2023, 'icd10' => ['I50.0'], 'archived' => true, 'version' => 'abc',
            'sections' => [
                ['title' => 'Диагностика', 'text' => 'Диагностика Критерии диагноза.'],
                ['title' => 'Информация', 'text' => 'служебное'],
            ],
        ]);
        $this->assertTrue($doc['archived']);
        $this->assertSame("## Диагностика\nКритерии диагноза.", $doc['text']);
    }

    public function test_pdf_text_becomes_sections_and_lists(): void
    {
        $text = PlainText::fromPdfText("ВВОДНАЯ ЧАСТЬ\nНазвание протокола: Стеноз\nаортального клапана.\n\n12\nМЕТОДЫ ДИАГНОСТИКИ\n• ЭКГ\n• ЭхоКГ\nМЗ РК\nкардио-\nлогия.");

        $sections = ProtocolText::sections($text);
        $this->assertSame(['Вводная часть', 'Методы диагностики'], array_column($sections, 'title'));
        $this->assertSame(['type' => 'p', 'text' => 'Название протокола: Стеноз аортального клапана.'], $sections[0]['blocks'][0]);
        $this->assertSame(['type' => 'ul', 'items' => ['ЭКГ', 'ЭхоКГ']], $sections[1]['blocks'][0]);
        $this->assertSame(['type' => 'p', 'text' => 'МЗ РК кардиология.'], $sections[1]['blocks'][1]);
    }

    public function test_pdf_numbered_and_wrapped_headings(): void
    {
        $text = PlainText::fromPdfText("9. ДИАГНОСТИКА И ЛЕЧЕНИЕ НА АМБУЛАТОРНОМ УРОВНЕ\nЖалобы.\n11. ДИАГНОСТИКА И ЛЕЧЕНИЕ НА ЭТАПЕ СКОРОЙ НЕОТЛОЖНОЙ\nПОМОЩИ\nосуществляется по стандартам.\n13. МЕДИЦИНСКАЯ РЕАБИЛИТАЦИЯ: смотрите Приложение 2.\n14.ПАЛЛИАТИВНАЯ ПОМОЩЬ: смотрите Приложение 3.");
        $sections = ProtocolText::sections($text);

        $this->assertSame(['9', '11', '13', '14'], array_column($sections, 'num'));
        $this->assertSame('Диагностика и лечение на этапе скорой неотложной помощи', $sections[1]['display']);
        $this->assertSame('Медицинская реабилитация', $sections[2]['display']);
        $this->assertSame([['type' => 'p', 'text' => 'смотрите Приложение 2.']], $sections[2]['blocks']);
    }

    public function test_legal_act_number_and_date(): void
    {
        $meta = LegalActMeta::parse(
            'Приказ "Об утверждении Положения об организациях здравоохранения"',
            'Приказ и.о. Министра здравоохранения Республики Казахстан от 22 сентября 2011 года № 647. Зарегистрирован',
            '647',
        );

        $this->assertSame(['title' => 'Об утверждении Положения об организациях здравоохранения', 'act_type' => 'order', 'number' => '647', 'adopted_at' => '2011-09-22'], $meta);
        $this->assertSame('code', LegalActMeta::parse('Кодекс Республики Казахстан «О здоровье народа и системе здравоохранения»')['act_type']);
    }
}
