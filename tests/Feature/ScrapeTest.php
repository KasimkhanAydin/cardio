<?php

namespace Tests\Feature;

use App\Enums\ProtocolStatus;
use App\Enums\ScrapeRunStatus;
use App\Jobs\ScrapeSource;
use App\Models\LegalAct;
use App\Models\Protocol;
use App\Models\ProtocolVersion;
use App\Models\Source;
use App\Models\SourceItem;
use App\Scraping\SourceSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Полный сбор с подменой сети: ответы сайтов берутся из samples/, настоящие сайты не трогаются.
 */
class ScrapeTest extends TestCase
{
    use RefreshDatabase;

    private const ENDO_LIST = 'https://endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/';

    /** Какие ссылки отдавать в списке endovascular (null — все из образца). */
    private ?array $endoLinks = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['cardio.scrape.delay_ms' => 0, 'cardio.scrape.ocr' => false]);
    }

    private function sample(string $path): string
    {
        return file_get_contents(base_path('samples/'.$path));
    }

    private function source(string $code): Source
    {
        return Source::query()->where('code', $code)->firstOrFail();
    }

    private function fakeEndovascular(): void
    {
        $samples = [
            'ibs-stabilnaya-stenokardiya-napryazheniya' => 'endovascular/item-1-ibs-stabilnaya-stenokardiya-napryazheniya.html',
            'ostryj-koronarnyj-sindrom-bez-pod-ema-segmenta-st' => 'endovascular/item-2-ostryj-koronarnyj-sindrom-bez-pod-ema-segmenta-st.html',
            'reabilitatsiya-podderzhivayushchaya' => 'endovascular/item-3-reabilitatsiya-podderzhivayushchaya.html',
        ];

        Http::fake(function (Request $request) use ($samples) {
            $url = $request->url();
            if ($url === self::ENDO_LIST) {
                $html = $this->sample('endovascular/list-2.html');
                if ($this->endoLinks !== null) {
                    // Оставляем в списке только нужные ссылки — так имитируем пропажу протокола с сайта.
                    $html = preg_replace_callback('~<a[^>]+href="[^"]*klinicheskie-protokoly-mz-rk/([^"/]+)/?"[^>]*>.*?</a>~s',
                        fn ($m) => in_array($m[1], $this->endoLinks, true) ? $m[0] : '', $html);
                }

                return Http::response($html, 200, ['Content-Type' => 'text/html']);
            }
            if ($url === 'https://endovascular.kz/ru/') {
                return Http::response('<html><body>главная без ссылок</body></html>');
            }
            foreach ($samples as $slug => $file) {
                if (str_contains($url, '/'.$slug)) {
                    return Http::response($this->sample($file), 200, ['Content-Type' => 'text/html']);
                }
            }
            if (preg_match('~klinicheskie-protokoly-mz-rk/([^/]+)/~', $url, $m)) {
                // Для протоколов без образца — короткая страница.
                return Http::response('<div class="entry-content"><h1>'.$m[1].'</h1><p>Одобрено Объединенной комиссией от «1» марта 2018 года Протокол №7</p><p>Категория пациентов: взрослые.</p><p>I25.1 текст</p></div>');
            }

            // Чужие адреса (например, emdel.kz) — пропускаем к следующей подмене в тесте.
            return str_contains($url, 'endovascular.kz') ? Http::response('not found', 404) : null;
        });
    }

    public function test_endovascular_full_cycle(): void
    {
        $this->fakeEndovascular();
        $sync = app(SourceSync::class);
        $source = $this->source('endovascular');

        // 1. Первый сбор: 6 протоколов
        $run = $sync->run($source);
        $this->assertSame(ScrapeRunStatus::Success, $run->status, (string) $run->error);
        $this->assertSame(6, $run->found);
        $this->assertSame(6, $run->created);
        $this->assertSame(6, Protocol::query()->count());

        $oks = Protocol::query()->where('normalized_title', 'like', 'острый коронарный синдром%')->firstOrFail();
        $this->assertSame('2016-06-23', $oks->approved_at->toDateString());
        $this->assertSame('5', $oks->okk_number);
        $this->assertSame(2016, $oks->year);
        $this->assertSame(ProtocolStatus::Active, $oks->status);
        $this->assertSame('oks', $oks->nosologyGroup->slug);
        $this->assertContains('I21.9', $oks->icdCodes->pluck('code')->all());
        $this->assertStringContainsString('.pdf', $oks->currentVersion->source_url);

        $this->get(route('protocols.show', $oks))->assertOk()->assertSee('Острый коронарный синдром')->assertSee('Протокол № 5');

        // 2. Повторный сбор: ничего не изменилось
        $this->travel(1)->days();
        $run = $sync->run($source);
        $this->assertSame(6, $run->unchanged);
        $this->assertSame(0, $run->created + $run->updated);
        $this->assertSame(6, ProtocolVersion::query()->count());

        // 3. Один протокол пропал с сайта
        $this->travel(1)->days();
        $this->endoLinks = ['ibs-stabilnaya-stenokardiya-napryazheniya', 'ostryj-koronarnyj-sindrom-bez-pod-ema-segmenta-st', 'reabilitatsiya-podderzhivayushchaya', 'sochetannoe-porazhenie-koronarnykh-arterij-i-klapannogo-apparata-serdtsa', 'obshchie-printsipy-i-trebovaniya-k-kachestvu-provedeniya-koronaroangiografii'];
        $run = $sync->run($source);
        $this->assertSame(1, $run->missing);
        $this->assertSame(1, Protocol::query()->where('status', ProtocolStatus::MissingInSource->value)->count());

        // 4. Вернулся
        $this->travel(1)->days();
        $this->endoLinks = null;
        $sync->run($source);
        $this->assertSame(0, Protocol::query()->where('status', ProtocolStatus::MissingInSource->value)->count());
    }

    public function test_emdel_merges_with_existing_card_and_marks_archived(): void
    {
        $this->fakeEndovascular();
        app(SourceSync::class)->run($this->source('endovascular'));

        $detailRequests = 0;
        Http::fake(function (Request $request) use (&$detailRequests) {
            $url = urldecode($request->url());
            if (str_starts_with($url, 'https://api.emdel.kz/api/v1/public/protocols?')) {
                if (! str_contains($url, 'specialty=Кардиология')) {
                    return Http::response(['data' => [], 'pagination' => ['page' => 1, 'pages' => 1, 'total' => 0]]);
                }

                return Http::response(['data' => [
                    ['slug' => 'ибс-1', 'title' => 'ИБС. Стабильная стенокардия напряжения', 'year' => 2019, 'icd10' => ['I20.8'], 'version' => 'v1'],
                    ['slug' => 'фп-2', 'title' => 'Фибрилляция и трепетание предсердий', 'year' => 2019, 'icd10' => ['I48'], 'version' => 'v1'],
                ], 'pagination' => ['page' => 1, 'limit' => 24, 'total' => 2, 'pages' => 1]]);
            }
            if (str_starts_with($url, 'https://api.emdel.kz/api/v1/public/protocols/')) {
                $detailRequests++;
                $slug = substr($url, strlen('https://api.emdel.kz/api/v1/public/protocols/'));

                return Http::response([
                    'title' => $slug === 'ибс-1' ? 'ИБС. Стабильная стенокардия напряжения' : 'Фибрилляция и трепетание предсердий',
                    'year' => 2019, 'icd10' => $slug === 'ибс-1' ? ['I20.8'] : ['I48'],
                    'archived' => $slug === 'фп-2', 'version' => 'v1',
                    'sections' => [['title' => 'Диагностика', 'text' => 'Диагностика Текст раздела.']],
                ]);
            }

            return Http::response('', 404);
        });

        $sync = app(SourceSync::class);
        $run = $sync->run($this->source('emdel'));
        $this->assertSame(ScrapeRunStatus::Success, $run->status, (string) $run->error);

        // ИБС склеилась с карточкой endovascular: 2 версии, действующая — 2019 (новее 2015).
        $ibs = Protocol::query()->where('normalized_title', 'ибс стабильная стенокардия напряжения')->sole();
        $this->assertSame(2, $ibs->versions()->count());
        $this->assertSame(2019, $ibs->year);
        $this->assertSame('emdel', $ibs->currentVersion->source->code);

        // Архивный на emdel протокол — «Устарел».
        $af = Protocol::query()->where('normalized_title', 'фибрилляция и трепетание предсердий')->sole();
        $this->assertSame(ProtocolStatus::Outdated, $af->status);
        $this->assertSame('af', $af->nosologyGroup->slug);

        // Повторный сбор: версии не изменились — карточки заново не запрашиваются.
        $before = $detailRequests;
        $this->travel(1)->days();
        $run = $sync->run($this->source('emdel'));
        $this->assertSame(2, $run->unchanged);
        $this->assertSame($before, $detailRequests);
    }

    public function test_kazcts_pdfs_become_protocols_and_orders(): void
    {
        if (! is_executable('/usr/bin/pdftotext') && ! is_executable('/usr/local/bin/pdftotext')) {
            $this->markTestSkipped('pdftotext не установлен (есть в Docker-образе)');
        }
        $pdf = $this->sample('kazcts/item-2-647pdf.pdf');
        Http::fake([
            'https://kazcts.kz/ru/npa-kp' => Http::response(
                '<h2>НПА</h2><a href="/storage/app/media/NPA_KP/647.pdf">Приказ "Об утверждении Положения об организациях здравоохранения"</a>'.
                '<h2>Клинические протокола</h2><a href="/storage/app/media/Klinicheskie%20protokola/Stenoz_aortalnogo_klapana.pdf">КЛИНИЧЕСКИЙ ПРОТОКОЛ ДИАГНОСТИКИ И ЛЕЧЕНИЯ СТЕНОЗ АОРТАЛЬНОГО КЛАПАНА</a>',
                200, ['Content-Type' => 'text/html']),
            'https://kazcts.kz/storage/*' => Http::response($pdf, 200, ['Content-Type' => 'application/pdf']),
        ]);

        $run = app(SourceSync::class)->run($this->source('kazcts'));
        $this->assertSame(ScrapeRunStatus::Success, $run->status, (string) $run->error);

        $act = LegalAct::query()->sole();
        $this->assertSame('647', $act->number);
        $this->assertSame('2011-09-22', $act->adopted_at->toDateString());
        $this->get('/npa')->assertOk()->assertSee('Об утверждении Положения');

        $protocol = Protocol::query()->sole();
        $this->assertSame('Стеноз аортального клапана', $protocol->title);
        $this->assertSame('valvular', $protocol->nosologyGroup?->slug);
        $this->assertNotEmpty($protocol->currentVersion->text);
        $this->assertSame('application/pdf', $protocol->currentVersion->mime_type);
    }

    public function test_broken_source_is_reported_as_failed(): void
    {
        Http::fake(['*' => Http::response('Service Unavailable', 503)]);

        $run = app(SourceSync::class)->run($this->source('endovascular'));

        $this->assertSame(ScrapeRunStatus::Failed, $run->status);
        $this->assertStringContainsString('503', $run->error);
        $this->assertSame(ScrapeRunStatus::Failed, $this->source('endovascular')->last_status);
        $this->get('/sources')->assertOk()->assertSee('Сбой');
    }

    public function test_command_queues_or_runs_sources(): void
    {
        Queue::fake();
        $this->artisan('cardio:scrape')->assertSuccessful();
        Queue::assertPushed(ScrapeSource::class, 3); // kazcts, endovascular, emdel

        $this->fakeEndovascular();
        $this->artisan('cardio:scrape endovascular --sync')->assertSuccessful()->expectsOutputToContain('Итог: Успешно');
        $this->assertSame(6, SourceItem::query()->count());

        $this->artisan('cardio:scrape adilet')->assertFailed(); // источник выключен
    }
}
