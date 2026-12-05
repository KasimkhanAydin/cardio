<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Справочники, без которых сайт не работает. Протоколы сюда не входят —
     * они появляются автоматически при сборе (этап 2).
     */
    public function run(): void
    {
        $this->call([
            SourceSeeder::class,
            NosologyGroupSeeder::class,
            SearchSynonymSeeder::class,
        ]);
    }
}
