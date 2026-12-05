<?php

namespace Tests\Feature;

use App\Enums\ProtocolType;
use App\Models\IcdCode;
use App\Models\Protocol;
use App\Scraping\ProtocolImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Раскладка по нозологиям — на случаях, которые встретились при первом реальном сборе.
 */
class ClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function groupFor(string $title, ProtocolType $type, array $icd = []): ?string
    {
        $protocol = Protocol::factory()->create(['title' => $title, 'type' => $type]);
        $protocol->icdCodes()->sync(collect($icd)->map(fn ($c) => IcdCode::query()->firstOrCreate(['code' => $c])->id));

        return app(ProtocolImporter::class)->classify($protocol->fresh('icdCodes'))?->slug;
    }

    public function test_rehabilitation_always_goes_to_rehabilitation(): void
    {
        $this->assertSame('rehabilitation', $this->groupFor(
            'Второй этап «Реабилитация II а» профиль «Кардиология и кардиохирургия» (взрослые)',
            ProtocolType::Rehabilitation, ['I21', 'I20.0', 'I35.0', 'Q21.1'],
        ));
    }

    public function test_title_beats_incidental_icd_codes(): void
    {
        $this->assertSame('heart-failure', $this->groupFor('Острая сердечная недостаточность', ProtocolType::DiagnosisTreatment, ['I21.0', 'I21.4', 'I50.1']));
        $this->assertSame('heart-failure', $this->groupFor('Хирургическое лечение хронической сердечной недостаточности - имплантация вспомогательных устройств', ProtocolType::Intervention, ['I42.0']));
        $this->assertSame('af', $this->groupFor('Катетерная аблация с использованием внутрисердечной эхокардиографии при фибрилляции предсердий', ProtocolType::Intervention));
        $this->assertSame('valvular', $this->groupFor('Стеноз аортального клапана', ProtocolType::DiagnosisTreatment, ['I35.0', 'I25.5', 'I50']));
    }

    public function test_icd_decides_between_groups_named_in_title(): void
    {
        $this->assertSame('valvular', $this->groupFor('Сочетанное поражение коронарных артерий и клапанного аппарата сердца', ProtocolType::DiagnosisTreatment, ['I35.0', 'I34.0', 'I25.1']));
    }

    public function test_fallbacks(): void
    {
        $this->assertSame('stable-cad', $this->groupFor('Атерогенные нарушения липидного обмена', ProtocolType::DiagnosisTreatment, ['I25.1']));
        $this->assertSame('interventions', $this->groupFor('Общие принципы и требования к качеству проведения криоаблации', ProtocolType::Intervention));
        $this->assertNull($this->groupFor('Нечто без кодов и слов', ProtocolType::DiagnosisTreatment));
    }

    public function test_reclassify_command_moves_misplaced_protocols(): void
    {
        $protocol = Protocol::factory()->create(['title' => 'Острая сердечная недостаточность', 'type' => ProtocolType::DiagnosisTreatment]);
        $oks = \App\Models\NosologyGroup::query()->where('slug', 'oks')->value('id');
        $protocol->forceFill(['nosology_group_id' => $oks])->save();

        $this->artisan('cardio:reclassify')->assertSuccessful()->expectsOutputToContain('перенесено 1');

        $this->assertSame('heart-failure', $protocol->fresh()->nosologyGroup->slug);
    }
}
