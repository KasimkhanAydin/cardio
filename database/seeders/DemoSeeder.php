<?php

namespace Database\Seeders;

use App\Enums\AgeGroup;
use App\Enums\LegalActStatus;
use App\Enums\LegalActType;
use App\Enums\ProtocolStatus;
use App\Enums\ProtocolType;
use App\Models\IcdCode;
use App\Models\LegalAct;
use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\ProtocolVersion;
use App\Models\Source;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Демо-данные, чтобы было что смотреть до запуска сборщиков (этап 2).
 *
 * Названия и коды МКБ похожи на настоящие, но это НЕ документы: тексты — заглушки,
 * номера и годы — примеры. Все записи помечены is_demo и удаляются командой
 * `php artisan cardio:demo --remove`.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            self::remove();

            $src = Source::query()->pluck('id', 'code');
            $grp = NosologyGroup::query()->pluck('id', 'slug');
            $T = ProtocolType::DiagnosisTreatment;
            $I = ProtocolType::Intervention;
            $R = ProtocolType::Rehabilitation;

            // [название, группа, тип, год, коды МКБ, [[источник, дней назад], ...]]
            $items = [
                'af' => ['Фибрилляция и трепетание предсердий', 'af', $T, 2025, ['I48.0', 'I48.1', 'I48.2', 'I48.3', 'I48.4', 'I48.9'], [['emdel', 21], ['kazcts', 4]]],
                'af-old' => ['Фибрилляция предсердий', 'af', $T, 2019, ['I48'], [['emdel', 400]]],
                'ablation' => ['Катетерная аблация при фибрилляции предсердий', 'af', $I, 2024, ['I48'], [['kazcts', 90]]],
                'laa' => ['Окклюзия ушка левого предсердия', 'af', $I, 2023, ['I48'], [['kazcts', 120]]],
                'cti' => ['Радиочастотная аблация каво-трикуспидального истмуса при трепетании предсердий', 'af', $I, 2023, ['I48.3'], [['kazcts', 120]]],
                'brady' => ['Брадиаритмии и нарушения проводимости', 'brady', $T, 2024, ['I44.2', 'I45.9', 'I49.5'], [['endovascular', 60]]],
                'pacemaker' => ['Имплантация постоянного электрокардиостимулятора', 'brady', $I, 2024, ['I44.2', 'I49.5'], [['kazcts', 60]]],
                'stemi' => ['Острый коронарный синдром с подъёмом сегмента ST', 'oks', $T, 2025, ['I21.0', 'I21.1', 'I21.2', 'I21.3'], [['endovascular', 45]]],
                'nstemi' => ['Острый коронарный синдром без подъёма сегмента ST', 'oks', $T, 2026, ['I20.0', 'I21.4'], [['endovascular', 50], ['kazcts', 9]]],
                'scad' => ['ИБС. Стабильная стенокардия напряжения', 'stable-cad', $T, 2024, ['I20.8', 'I25.1'], [['endovascular', 80]]],
                'chf' => ['Хроническая сердечная недостаточность', 'heart-failure', $T, 2026, ['I50.0', 'I50.1', 'I50.9'], [['emdel', 70], ['kazcts', 12]]],
                'ah' => ['Артериальная гипертензия', 'hypertension', $T, 2026, ['I10', 'I11.9', 'I12.9', 'I13.9', 'I15.9'], [['emdel', 15]]],
                'tavi' => ['Транскатетерная имплантация аортального клапана', 'valvular', $I, 2026, ['I35.0'], [['kazcts', 6]]],
                'pah' => ['Лёгочная артериальная гипертензия', 'pulmonary', $T, 2026, ['I27.0'], [['emdel', 18]]],
                'hcm' => ['Гипертрофическая кардиомиопатия', 'cardiomyopathies', $T, 2024, ['I42.1', 'I42.2'], [['emdel', 150]]],
                'asd' => ['Дефект межпредсердной перегородки у взрослых', 'congenital', $T, 2023, ['Q21.1'], [['emdel', 160]]],
                'rehab' => ['Медицинская реабилитация после кардиохирургических вмешательств', 'rehabilitation', $R, 2023, ['Z95.1'], [['kazcts', 170]]],
            ];

            $made = [];
            foreach ($items as $key => [$title, $group, $type, $year, $codes, $versions]) {
                $firstDays = max(array_column($versions, 1));
                $protocol = Protocol::query()->create([
                    'title' => $title,
                    'type' => $type,
                    'age_group' => AgeGroup::Adult,
                    'status' => ProtocolStatus::Active,
                    'nosology_group_id' => $grp[$group] ?? null,
                    'year' => $year,
                    'first_seen_at' => now()->subDays($firstDays),
                    'last_checked_at' => now()->subHours(3),
                    'is_demo' => true,
                ]);

                $current = null;
                foreach ($versions as [$sourceCode, $daysAgo]) {
                    $source = Source::query()->find($src[$sourceCode]);
                    $current = ProtocolVersion::query()->create([
                        'protocol_id' => $protocol->id,
                        'source_id' => $source->id,
                        'title' => $title,
                        'source_url' => $source->base_url,
                        'source_page_url' => $source->base_url,
                        'mime_type' => 'text/html',
                        'content_hash' => hash('sha256', $key.$sourceCode.$daysAgo),
                        'text' => self::text($title),
                        'year' => $year,
                        'fetched_at' => now()->subDays($daysAgo)->setTime(3, 0),
                    ]);
                }
                $protocol->update(['current_version_id' => $current->id]);

                $protocol->icdCodes()->sync(collect($codes)->map(
                    fn (string $code) => IcdCode::query()->firstOrCreate(['code' => $code])->id,
                ));

                $made[$key] = $protocol;
            }

            // Старая редакция ФП заменена новой.
            $made['af-old']->forceFill([
                'status' => ProtocolStatus::Outdated,
                'superseded_by_id' => $made['af']->id,
                'updated_at' => now()->subDays(4)->setTime(3, 5),
            ])->saveQuietly();

            // НПА
            $adilet = $src['adilet'];
            $acts = [
                'code' => ['Кодекс Республики Казахстан «О здоровье народа и системе здравоохранения»', LegalActType::Code, LegalActStatus::Active, null],
                'standard' => ['Стандарт организации оказания кардиологической и кардиохирургической помощи', LegalActType::Standard, LegalActStatus::Active, 10],
                'rules' => ['Правила разработки и пересмотра клинических протоколов', LegalActType::Rules, LegalActStatus::Active, null],
                'formulary' => ['Казахстанский национальный лекарственный формуляр', LegalActType::Order, LegalActStatus::Active, null],
                'old-standard' => ['Стандарт организации оказания кардиологической помощи (прежняя редакция)', LegalActType::Standard, LegalActStatus::Expired, null],
            ];
            $legal = [];
            foreach ($acts as $key => [$title, $type, $status, $amendedDaysAgo]) {
                $act = LegalAct::query()->create([
                    'source_id' => $adilet,
                    'title' => $title,
                    'act_type' => $type,
                    'status' => $status,
                    'amended_at' => $amendedDaysAgo ? now()->subDays($amendedDaysAgo)->toDateString() : null,
                    'external_id' => 'demo-'.$key,
                    'source_url' => 'https://adilet.zan.kz/rus',
                    'first_seen_at' => now()->subDays(90),
                    'last_checked_at' => now()->subHours(3),
                    'is_demo' => true,
                ]);
                if ($status === LegalActStatus::Expired) {
                    $act->forceFill(['updated_at' => now()->subDays(25)])->saveQuietly();
                }
                $legal[$key] = $act;
            }

            foreach (['af', 'stemi', 'nstemi', 'chf', 'ah', 'tavi'] as $key) {
                $made[$key]->legalActs()->attach([$legal['standard']->id, $legal['formulary']->id]);
            }
        });
    }

    public static function remove(): void
    {
        $ids = Protocol::query()->where('is_demo', true)->pluck('id');
        if ($ids->isNotEmpty()) {
            Protocol::query()->whereIn('superseded_by_id', $ids)->update(['superseded_by_id' => null]);
            Protocol::query()->whereIn('id', $ids)->delete();
        }
        LegalAct::query()->where('is_demo', true)->delete();
    }

    private static function text(string $title): string
    {
        return <<<TXT
        ## Общая информация
        Это демонстрационная запись «{$title}». Здесь будет текст клинического протокола, извлечённый из документа-первоисточника.
        - Название, год и коды МКБ-10 — примеры для проверки интерфейса.
        - Для диагностики и лечения пациентов используйте только официальный документ.

        ## Диагностика
        Раздел заполнится текстом из документа: критерии диагноза, обязательные и дополнительные исследования.

        ## Лечение
        Раздел заполнится текстом из документа: немедикаментозное и медикаментозное лечение, хирургические вмешательства.
        ### Лекарственные средства
        Перечень препаратов и дозировки будут взяты только из первоисточника.

        ## Показания к госпитализации
        Раздел заполнится текстом из документа: экстренная и плановая госпитализация.

        ## Реабилитация
        Раздел заполнится текстом из документа.
        TXT;
    }
}
