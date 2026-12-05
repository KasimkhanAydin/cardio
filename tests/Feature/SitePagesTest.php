<?php

namespace Tests\Feature;

use App\Models\Protocol;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seed(DemoSeeder::class);
    }

    private function protocol(string $title): Protocol
    {
        return Protocol::query()->where('title', $title)->firstOrFail();
    }

    public function test_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Найдите клинический протокол')
            ->assertSee('Демо-данные')
            ->assertSee('Аритмии')
            ->assertSee('Транскатетерная имплантация аортального клапана')
            ->assertSee('CHA₂DS₂-VASc');
    }

    public function test_search_expands_abbreviations(): void
    {
        $this->get('/search?q=ФП')
            ->assertOk()
            ->assertSee('Включая расшифровку: фибрилляция предсердий')
            ->assertSee('Фибрилляция и трепетание предсердий')
            ->assertDontSee('Гипертрофическая кардиомиопатия');
    }

    public function test_search_by_icd_code_including_kazakh_letter(): void
    {
        foreach (['I48', 'i48', 'І48'] as $q) {
            $this->get('/search?q='.urlencode($q))
                ->assertOk()
                ->assertSee('Катетерная аблация при фибрилляции предсердий')
                ->assertDontSee('Артериальная гипертензия</a>', false);
        }
    }

    public function test_search_with_typo_shows_suggestions(): void
    {
        $this->get('/search?q='.urlencode('фибриляция'))
            ->assertOk()
            ->assertSee('ничего не найдено')
            ->assertSee('Возможно, вы искали');
    }

    public function test_search_filters(): void
    {
        $this->get('/search?groups[]=hypertension')
            ->assertOk()
            ->assertSee('Артериальная гипертензия</a>', false)
            ->assertDontSee('Фибрилляция и трепетание предсердий</a>', false);

        $this->get('/search?q='.urlencode('фибрилляция').'&active=1')
            ->assertOk()
            ->assertSee('Фибрилляция и трепетание предсердий</a>', false)
            ->assertDontSee('>Фибрилляция предсердий</a>', false);

        $this->get('/search?types[]=intervention&sort=title')
            ->assertOk()
            ->assertSee('Окклюзия ушка левого предсердия')
            ->assertDontSee('Хроническая сердечная недостаточность</a>', false);
    }

    public function test_search_rejects_unknown_filter_values(): void
    {
        $this->get('/search?groups[]=nope')->assertRedirect();
    }

    public function test_search_legal_acts_tab(): void
    {
        $this->get('/search?tab=npa&q='.urlencode('стандарт'))
            ->assertOk()
            ->assertSee('Стандарт организации оказания кардиологической и кардиохирургической помощи');
    }

    public function test_catalog(): void
    {
        $this->get('/catalog')
            ->assertOk()
            ->assertSee('Каталог протоколов')
            ->assertSee('Фибрилляция и трепетание предсердий')
            ->assertDontSee('>Фибрилляция предсердий<', false);

        $this->get('/catalog?active=0&group=arrhythmias')
            ->assertOk()
            ->assertSee('Фибрилляция предсердий');
    }

    public function test_protocol_page(): void
    {
        $af = $this->protocol('Фибрилляция и трепетание предсердий');

        $this->get(route('protocols.show', $af))
            ->assertOk()
            ->assertSee('Фибрилляция и трепетание предсердий')
            ->assertSee('Действует')
            ->assertSee('Содержание')
            ->assertSee('Связанные калькуляторы')
            ->assertSee('Связанные НПА')
            ->assertSee('I48.0')
            ->assertSee('kazcts.kz');
    }

    public function test_outdated_protocol_points_to_current_version(): void
    {
        $old = Protocol::query()->where('title', 'Фибрилляция предсердий')->where('year', 2019)->firstOrFail();

        $this->get(route('protocols.show', $old))
            ->assertOk()
            ->assertSee('Устарел')
            ->assertSee('Открыть действующую версию');
    }

    public function test_legal_acts_page(): void
    {
        $this->get('/npa')
            ->assertOk()
            ->assertSee('Кодекс Республики Казахстан')
            ->assertSee('Скрыто 1 акт, утративший силу')
            ->assertDontSee('прежняя редакция');

        $this->get('/npa?status=all')->assertOk()->assertSee('прежняя редакция');
        $this->get('/npa?act_type=code')->assertOk()->assertDontSee('лекарственный формуляр');
    }

    public function test_calculators(): void
    {
        $this->get('/calculators')->assertOk()->assertSee('HAS-BLED');

        foreach (['cha2ds2-vasc', 'has-bled', 'ckd-epi'] as $slug) {
            $this->get('/calculators/'.$slug)->assertOk()->assertSee('data-calc="'.$slug.'"', false);
        }

        $this->get('/calculators/grace')->assertOk()->assertSee('Калькулятор готовится');
        $this->get('/calculators/nope')->assertNotFound();
    }

    public function test_updates_page(): void
    {
        $this->get('/updates')
            ->assertOk()
            ->assertSee('Транскатетерная имплантация аортального клапана')
            ->assertSee('Обновлён')
            ->assertSee('Устарел');

        $this->get('/updates?kind=npa')->assertOk()->assertSee('Внесены изменения')->assertSee('Утратил силу');
        $this->get('/updates?group=hypertension&kind=protocols')->assertOk()->assertSee('Артериальная гипертензия')->assertDontSee('Транскатетерная');
    }

    public function test_favorites(): void
    {
        $af = $this->protocol('Фибрилляция и трепетание предсердий');

        $this->get('/favorites')->assertOk()->assertSee('Избранное');
        $this->get('/favorites/cards?slugs='.$af->slug.',missing-slug')
            ->assertOk()
            ->assertSee('Фибрилляция и трепетание предсердий');
    }

    public function test_static_pages(): void
    {
        foreach (['/more', '/sources', '/about', '/disclaimer'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/sources')->assertSee('kazcts.kz')->assertSee('Подключается');
    }

    public function test_demo_banner_disappears_after_removal(): void
    {
        $this->artisan('cardio:demo --remove')->assertSuccessful();

        $this->assertSame(0, Protocol::query()->count());
        $this->get('/')->assertOk()->assertDontSee('Демо-данные');
        $this->get('/search?q=ФП')->assertOk()->assertSee('ничего не найдено');
    }
}
