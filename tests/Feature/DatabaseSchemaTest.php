<?php

namespace Tests\Feature;

use App\Enums\ProtocolStatus;
use App\Enums\SourceKind;
use App\Models\IcdCode;
use App\Models\LegalAct;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\ProtocolVersion;
use App\Models\SearchSynonym;
use App\Models\Source;
use App\Models\SourceItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_fill_reference_data_and_can_run_twice(): void
    {
        $this->seed();
        $this->seed(); // повторный запуск не должен создавать дубли

        $this->assertSame(5, Source::query()->count());
        $this->assertSame(3, Source::query()->active()->ofKind(SourceKind::Protocols)->count());
        $this->assertSame(10, NosologyGroup::query()->roots()->where('show_on_home', true)->count());
        $this->assertSame(['фибрилляция предсердий', 'мерцательная аритмия'], SearchSynonym::query()->where('term', 'фп')->first()->synonyms);

        $af = NosologyGroup::query()->where('slug', 'af')->firstOrFail();
        $this->assertSame('arrhythmias', $af->parent->slug);
        $this->assertSame(['af', 'svt', 'ventricular', 'brady'], $af->parent->children()->ordered()->pluck('slug')->all());
        $this->assertSame('ibs-oks', NosologyGroup::query()->roots()->ordered()->value('slug'));
    }

    public function test_longest_icd_prefix_wins(): void
    {
        $this->seed();

        $groups = NosologyGroup::query()->get();
        $best = fn (string $code) => NosologyGroup::bestMatchForIcd($groups, $code)?->slug;

        $this->assertSame('oks', $best('I20.0'));
        $this->assertSame('stable-cad', $best('I20.8'));
        $this->assertSame('svt', $best('I45.6'));
        $this->assertSame('af', $best('I48.1'));        // подгруппа важнее группы при равном префиксе
        $this->assertSame('heart-failure', $best('I50.0'));
        $this->assertSame('congenital', $best('Q21.1'));
        $this->assertNull($best('J18.9'));
    }

    public function test_protocol_gets_unique_slug_and_normalized_title(): void
    {
        $a = Protocol::factory()->create(['title' => 'Фибрилляция предсердий']);
        $b = Protocol::factory()->create(['title' => 'Фибрилляция  предсердий!']);

        $this->assertNotSame($a->slug, $b->slug);
        $this->assertStringStartsWith($a->slug, $b->slug);
        $this->assertSame('фибрилляция предсердий', $a->normalized_title);
        $this->assertSame($a->normalized_title, $b->normalized_title);

        $a->update(['title' => 'Фибрилляция и трепетание предсердий']);
        $this->assertSame('фибрилляция и трепетание предсердий', $a->fresh()->normalized_title);
    }

    public function test_protocol_relations(): void
    {
        $protocol = Protocol::factory()->create();
        $old = ProtocolVersion::factory()->for($protocol)->create(['year' => 2019]);
        $new = ProtocolVersion::factory()->for($protocol)->create(['year' => 2025]);
        $protocol->update(['current_version_id' => $new->id]);

        $icd = IcdCode::query()->create(['code' => 'I48']);
        $protocol->icdCodes()->attach($icd);

        $act = LegalAct::factory()->create();
        $protocol->legalActs()->attach($act);

        $protocol->refresh();

        $this->assertTrue($protocol->currentVersion->is($new));
        $this->assertSame([$new->id, $old->id], $protocol->versionsLatestFirst->pluck('id')->all());
        $this->assertTrue($new->fresh()->isCurrent());
        $this->assertFalse($old->fresh()->isCurrent());
        $this->assertSame(['I48'], $protocol->icdCodes->pluck('code')->all());
        $this->assertSame(2, $protocol->versions()->count());
        $this->assertTrue($act->protocols->first()->is($protocol));
        $this->assertSame(ProtocolStatus::Active, $protocol->status);
        $this->assertTrue($protocol->isActive());
        $this->assertSame(1, Protocol::query()->active()->count());
    }

    public function test_source_item_morphs_to_protocol_with_short_type(): void
    {
        $protocol = Protocol::factory()->create();
        $source = Source::factory()->create();

        $item = SourceItem::query()->create([
            'source_id' => $source->id,
            'external_key' => 'https://example.kz/a.pdf',
            'url' => 'https://example.kz/a.pdf',
            'item_type' => 'protocol',
            'item_id' => $protocol->id,
        ]);

        $this->assertTrue($item->fresh()->item->is($protocol));
        $this->assertSame(1, $protocol->sourceItems()->count());
    }
}
