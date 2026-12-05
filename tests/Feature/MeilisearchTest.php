<?php

namespace Tests\Feature;

use App\Models\Protocol;
use App\Support\Highlight;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Поиск через Meilisearch — с подменой его HTTP-ответов (настоящий Meilisearch в тестах не нужен).
 */
class MeilisearchTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array> тела запросов поиска, которые ушли в Meilisearch */
    private array $searches = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seed(DemoSeeder::class);
        config(['cardio.meilisearch.enabled' => true, 'cardio.meilisearch.host' => 'http://meili.test', 'cardio.meilisearch.key' => 'secret']);
    }

    private function protocol(string $title): Protocol
    {
        return Protocol::query()->where('title', $title)->firstOrFail();
    }

    /** @param  list<int>  $ids  что вернуть как результат поиска, в этом порядке */
    private function fakeMeili(array $ids, int $searchStatus = 200): void
    {
        Http::fake(function (Request $request) use ($ids, $searchStatus) {
            $url = $request->url();
            if (str_ends_with($url, '/health')) {
                return Http::response(['status' => 'available']);
            }
            if (str_ends_with($url, '/indexes/protocols/search')) {
                $this->searches[] = $request->data();
                if ($searchStatus !== 200) {
                    return Http::response(['message' => 'boom'], $searchStatus);
                }
                $hits = array_map(fn ($id) => ['id' => $id, '_formatted' => ['id' => $id, 'text' => '…при <script>x</script> ⟦фибрилляции⟧ предсердий…']], $ids);

                return Http::response([
                    'hits' => ($request->data()['hitsPerPage'] ?? 20) === 0 ? [] : $hits,
                    'totalHits' => count($ids),
                    'facetDistribution' => ['root_group' => ['arrhythmias' => count($ids)]],
                ]);
            }
            if (str_contains($url, '/tasks/')) {
                return Http::response(['status' => 'succeeded']);
            }

            return Http::response(['taskUid' => 1], 202); // настройки, документы, удаление
        });
    }

    public function test_text_search_goes_to_meilisearch_and_keeps_its_order(): void
    {
        $a = $this->protocol('Окклюзия ушка левого предсердия');
        $b = $this->protocol('Фибрилляция и трепетание предсердий');
        $this->fakeMeili([$a->id, $b->id]);

        $this->get('/search?q='.urlencode('фибриляция').'&groups[]=arrhythmias&active=1&sort=new')
            ->assertOk()
            ->assertSee('с учётом опечаток')
            ->assertSeeInOrder(['Окклюзия ушка левого предсердия', 'Фибрилляция и трепетание предсердий'])
            ->assertSee('<mark>фибрилляции</mark>', false)
            ->assertDontSee('<script>x</script>', false);

        $main = collect($this->searches)->firstWhere('hitsPerPage', 20);
        $this->assertSame('фибриляция', $main['q']);
        $this->assertContains(['root_group = "arrhythmias"'], $main['filter']);
        $this->assertContains('status = "active"', $main['filter']);
        $this->assertSame(['year:desc'], $main['sort']);
        $this->assertNotNull(collect($this->searches)->firstWhere('hitsPerPage', 0), 'счётчики групп — отдельным запросом с фасетами');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer secret'));
    }

    public function test_kazakh_letter_in_icd_query_is_normalized(): void
    {
        $this->fakeMeili([]);
        $this->get('/search?q='.urlencode('І48'))->assertOk();

        $this->assertSame('I48', $this->searches[0]['q']);
    }

    public function test_falls_back_to_database_when_meilisearch_fails(): void
    {
        $this->fakeMeili([], 500);

        $this->get('/search?q='.urlencode('фибрилляция'))
            ->assertOk()
            ->assertSee('Фибрилляция и трепетание предсердий')
            ->assertDontSee('с учётом опечаток');
    }

    public function test_empty_query_uses_database_without_meilisearch(): void
    {
        $this->fakeMeili([]);

        $this->get('/search?groups[]=hypertension')->assertOk()->assertSee('Артериальная гипертензия</a>', false);
        $this->assertSame([], $this->searches);
    }

    public function test_suggestions(): void
    {
        $af = $this->protocol('Фибрилляция и трепетание предсердий');
        $this->fakeMeili([$af->id]);

        $this->getJson('/search/suggest?q='.urlencode('фибр'))
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Фибрилляция и трепетание предсердий')
            ->assertJsonPath('items.0.url', route('protocols.show', $af));

        $this->getJson('/search/suggest?q=ф')->assertOk()->assertJsonCount(0, 'items');

        config(['cardio.meilisearch.enabled' => false]);
        $this->getJson('/search/suggest?q='.urlencode('гипертензия'))->assertOk()->assertJsonFragment(['title' => 'Артериальная гипертензия']);
    }

    public function test_index_rebuild_sends_settings_with_synonyms_and_documents(): void
    {
        $this->fakeMeili([]);

        $this->artisan('cardio:search-index')->assertSuccessful()->expectsOutputToContain('протоколов: 17');

        Http::assertSent(function (Request $r) {
            if (! str_ends_with($r->url(), '/indexes/protocols/settings')) {
                return false;
            }
            $syn = $r->data()['synonyms'];

            return in_array('фибрилляция предсердий', $syn['фп'], true)
                && in_array('фп', $syn['фибрилляция предсердий'], true)
                && in_array('root_group', $r->data()['filterableAttributes'], true);
        });
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/documents?primaryKey=id')
            && collect($r->data())->contains(fn ($d) => $d['title'] === 'Фибрилляция и трепетание предсердий'
                && $d['root_group'] === 'arrhythmias' && in_array('I48', $d['icd_short'], true) && $d['text'] !== ''));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/documents/delete') && str_starts_with($r->data()['filter'], 'id NOT IN ['));
    }

    public function test_highlight_escapes_html(): void
    {
        $this->assertSame('&lt;b&gt;x&lt;/b&gt; <mark>фп</mark>', Highlight::html('<b>x</b> ⟦фп⟧'));
    }
}
