<?php

namespace App\Console\Commands;

use App\Search\ProtocolIndex;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class DemoData extends Command
{
    protected $signature = 'cardio:demo {--remove : Удалить демо-данные}';

    protected $description = 'Добавить (или удалить) демо-протоколы и демо-НПА для проверки интерфейса';

    public function handle(ProtocolIndex $index): int
    {
        if ($this->option('remove')) {
            DemoSeeder::remove();
            $index->rebuild();
            $this->info('Демо-данные удалены.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        $index->rebuild();
        $this->info('Демо-данные добавлены. Удалить: php artisan cardio:demo --remove');

        return self::SUCCESS;
    }
}
