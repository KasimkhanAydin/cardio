<?php

namespace Tests\Feature;

use App\Services\ProtocolSearch;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtocolSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_interpretation_of_queries(): void
    {
        $this->seed();
        $search = app(ProtocolSearch::class);

        $this->assertSame(['фибрилляция предсердий', 'мерцательная аритмия'], $search->interpret('ФП')['expansions']);
        $this->assertSame('I48', $search->interpret('i48')['icd']);
        $this->assertSame('I48.0', $search->interpret('І48.0')['icd']);
        $this->assertNull($search->interpret('фибрилляция предсердий')['icd']);
        $this->assertSame([], $search->interpret('  ')['terms']);
    }

    public function test_words_match_in_any_order_and_group_counts(): void
    {
        $this->seed();
        $this->seed(DemoSeeder::class);
        $search = app(ProtocolSearch::class);

        $this->assertSame(1, $search->countProtocols(['q' => 'стенокардия стабильная']));
        $this->assertSame(1, $search->countProtocols(['q' => 'хсн']));

        $counts = $search->groupCounts(['active' => true]);
        $this->assertSame(6, $counts['arrhythmias']); // 4 ФП/ТП (без устаревшего) + 2 брадиаритмии
        $this->assertSame(3, $counts['ibs-oks']);
    }
}
