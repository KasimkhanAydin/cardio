<?php

namespace Database\Seeders;

use App\Enums\SourceKind;
use App\Models\Source;
use Illuminate\Database\Seeder;

class SourceSeeder extends Seeder
{
    /**
     * Сайты-источники. Повторный запуск обновляет записи, а не дублирует их.
     * Источники НПА пока выключены — их сборщики появятся на этапе 5.
     */
    public function run(): void
    {
        $sources = [
            [
                'code' => 'kazcts',
                'name' => 'kazcts.kz',
                'base_url' => 'https://kazcts.kz/ru/npa-kp',
                'driver' => 'kazcts',
                'kind' => SourceKind::Protocols,
                'priority' => 70,
                'is_official' => false,
                'is_active' => true,
            ],
            [
                'code' => 'endovascular',
                'name' => 'endovascular.kz',
                'base_url' => 'https://endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/',
                'driver' => 'endovascular',
                'kind' => SourceKind::Protocols,
                'priority' => 60,
                'is_official' => false,
                'is_active' => true,
            ],
            [
                'code' => 'emdel',
                'name' => 'emdel.kz',
                'base_url' => 'https://emdel.kz/protocols/',
                'driver' => 'emdel',
                'kind' => SourceKind::Protocols,
                'priority' => 40,
                'is_official' => false,
                'is_active' => true,
            ],
            [
                'code' => 'adilet',
                'name' => 'adilet.zan.kz',
                'base_url' => 'https://adilet.zan.kz/rus',
                'driver' => 'adilet',
                'kind' => SourceKind::LegalActs,
                'priority' => 100,
                'is_official' => true,
                'is_active' => false,
            ],
            [
                'code' => 'kazcts-npa',
                'name' => 'kazcts.kz (НПА)',
                'base_url' => 'https://kazcts.kz/ru/npa-kp',
                'driver' => 'kazcts-npa',
                'kind' => SourceKind::LegalActs,
                'priority' => 50,
                'is_official' => false,
                'is_active' => false,
            ],
        ];

        foreach ($sources as $data) {
            Source::query()->updateOrCreate(['code' => $data['code']], $data);
        }
    }
}
