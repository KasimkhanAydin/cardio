<?php

namespace Database\Seeders;

use App\Models\NosologyGroup;
use Illuminate\Database\Seeder;

class NosologyGroupSeeder extends Seeder
{
    /**
     * Каталог нозологий. icd_prefixes — для автоматической привязки протоколов по кодам МКБ-10
     * (выигрывает самый длинный совпавший префикс), keywords — запасной вариант по словам в названии.
     *
     * Перед запуском в продакшн список стоит показать практикующему кардиологу.
     */
    public function run(): void
    {
        $groups = [
            [
                'slug' => 'ibs-oks', 'name' => 'Ишемическая болезнь сердца и ОКС', 'short_name' => 'ИБС/ОКС',
                'icd_prefixes' => ['I20', 'I21', 'I22', 'I23', 'I24', 'I25'],
                'keywords' => ['ишемическ', 'стенокард', 'коронарн', 'инфаркт миокарда'],
                'show_on_home' => true,
                'children' => [
                    [
                        'slug' => 'oks', 'name' => 'Острый коронарный синдром', 'short_name' => 'ОКС',
                        'icd_prefixes' => ['I20.0', 'I21', 'I22', 'I23', 'I24'],
                        'keywords' => ['острый коронарный', 'инфаркт миокарда', 'нестабильная стенокардия'],
                    ],
                    [
                        'slug' => 'stable-cad', 'name' => 'Стабильная ИБС', 'short_name' => 'Стабильная ИБС',
                        'icd_prefixes' => ['I20.1', 'I20.8', 'I20.9', 'I25'],
                        'keywords' => ['стабильная стенокардия', 'хроническая ишемическая'],
                    ],
                ],
            ],
            [
                'slug' => 'arrhythmias', 'name' => 'Нарушения ритма и проводимости', 'short_name' => 'Аритмии',
                'icd_prefixes' => ['I44', 'I45', 'I46', 'I47', 'I48', 'I49', 'R00'],
                'keywords' => ['аритми', 'фибрилляц', 'трепетан', 'тахикард', 'брадикард', 'блокад', 'синусового узла'],
                'show_on_home' => true,
                'children' => [
                    [
                        'slug' => 'af', 'name' => 'Фибрилляция и трепетание предсердий', 'short_name' => 'ФП/ТП',
                        'icd_prefixes' => ['I48'],
                        'keywords' => ['фибрилляц предсерд', 'трепетан предсерд'],
                    ],
                    [
                        'slug' => 'svt', 'name' => 'Наджелудочковые тахикардии', 'short_name' => 'НЖТ',
                        'icd_prefixes' => ['I47.1', 'I45.6'],
                        'keywords' => ['наджелудочков', 'вольфа паркинсона уайта'],
                    ],
                    [
                        'slug' => 'ventricular', 'name' => 'Желудочковые аритмии и внезапная сердечная смерть', 'short_name' => 'ЖТ/ВСС',
                        'icd_prefixes' => ['I47.2', 'I49.0', 'I46'],
                        'keywords' => ['желудочков тахикард', 'фибрилляц желудочк', 'желудочков нарушени', 'внезапн'],
                    ],
                    [
                        'slug' => 'brady', 'name' => 'Брадиаритмии и блокады', 'short_name' => 'Брадиаритмии',
                        'icd_prefixes' => ['I44', 'I45', 'I49.5', 'R00.1'],
                        'keywords' => ['брадикард', 'блокад', 'слабости синусового'],
                    ],
                ],
            ],
            [
                'slug' => 'heart-failure', 'name' => 'Сердечная недостаточность', 'short_name' => 'ХСН',
                'icd_prefixes' => ['I50'],
                'keywords' => ['сердечн недостаточност', 'вспомогательн кровообращ', 'вспомогательн устройств'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'hypertension', 'name' => 'Артериальная гипертензия', 'short_name' => 'АГ',
                'icd_prefixes' => ['I10', 'I11', 'I12', 'I13', 'I15'],
                'keywords' => ['артериальн гипертенз', 'гипертоническ'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'valvular', 'name' => 'Пороки клапанов сердца', 'short_name' => 'Пороки',
                'icd_prefixes' => ['I05', 'I06', 'I07', 'I08', 'I34', 'I35', 'I36', 'I37', 'I38'],
                'keywords' => ['клапан', 'стеноз аорт', 'аортальн стеноз', 'митральн', 'трикуспидальн'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'congenital', 'name' => 'Врождённые пороки сердца', 'short_name' => 'ВПС',
                'icd_prefixes' => ['Q20', 'Q21', 'Q22', 'Q23', 'Q24', 'Q25', 'Q26', 'Q27', 'Q28'],
                'keywords' => ['врожденн', 'дефект межпредсерд', 'дефект межжелудоч', 'артериальн проток'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'cardiomyopathies', 'name' => 'Кардиомиопатии', 'short_name' => 'КМП',
                'icd_prefixes' => ['I42', 'I43'],
                'keywords' => ['кардиомиопат'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'pulmonary', 'name' => 'Лёгочная гипертензия и ТЭЛА', 'short_name' => 'ЛГ/ТЭЛА',
                'icd_prefixes' => ['I26', 'I27', 'I28'],
                'keywords' => ['легочн гипертенз', 'легочной гипертенз', 'тромбоэмболи легочн'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'inflammatory', 'name' => 'Миокардиты, перикардиты, эндокардиты', 'short_name' => 'Воспалительные',
                'icd_prefixes' => ['I01', 'I30', 'I31', 'I32', 'I33', 'I40', 'I41'],
                'keywords' => ['миокардит', 'перикардит', 'эндокардит'],
                'show_on_home' => false,
            ],
            [
                'slug' => 'aorta', 'name' => 'Заболевания аорты', 'short_name' => 'Аорта',
                'icd_prefixes' => ['I71'],
                'keywords' => ['аневризм аорт', 'расслоени аорт'],
                'show_on_home' => false,
            ],
            [
                'slug' => 'interventions', 'name' => 'Интервенции и кардиохирургия', 'short_name' => 'Вмешательства',
                'description' => 'ЧКВ · аблация · имплантация устройств',
                'icd_prefixes' => [],
                'keywords' => ['вмешательств', 'имплантац', 'аблац', 'шунтирован', 'транскатетер', 'коронароангиограф', 'трансплантац', 'экмо'],
                'show_on_home' => true,
            ],
            [
                'slug' => 'rehabilitation', 'name' => 'Кардиореабилитация', 'short_name' => 'Реабилитация',
                'description' => 'После ОКС и вмешательств',
                'icd_prefixes' => [],
                'keywords' => ['реабилитац'],
                'show_on_home' => true,
            ],
        ];

        foreach ($groups as $sort => $data) {
            $children = $data['children'] ?? [];
            unset($data['children']);

            $parent = NosologyGroup::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data + ['sort' => ($sort + 1) * 10, 'parent_id' => null],
            );

            foreach ($children as $childSort => $child) {
                NosologyGroup::query()->updateOrCreate(
                    ['slug' => $child['slug']],
                    $child + ['sort' => ($childSort + 1) * 10, 'parent_id' => $parent->id, 'show_on_home' => false],
                );
            }
        }
    }
}
