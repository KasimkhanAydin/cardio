<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FetchSamplesTest extends TestCase
{
    public function test_saves_lists_and_linked_documents(): void
    {
        Http::fake([
            'kazcts.kz/ru/npa-kp' => Http::response('<a href="/storage/app/media/KP/1.pdf">КП 1</a><a href="https://kazcts.kz/storage/2.pdf">КП 2</a>', 200, ['Content-Type' => 'text/html']),
            'kazcts.kz/storage/*' => Http::response('%PDF-1.4 test', 200, ['Content-Type' => 'application/pdf']),
            'endovascular.kz/ru/' => Http::response('<a href="/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/ibs-stabilnaya/">ИБС</a>', 200, ['Content-Type' => 'text/html']),
            'endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/' => Http::response('', 404),
            'endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/ibs-stabilnaya/' => Http::response('<h1>ИБС</h1>', 200, ['Content-Type' => 'text/html']),
            'emdel.kz/protocols/' => Http::response('<a href="/protocols/view/?slug=fp-1&amp;x=1">ФП</a>', 200, ['Content-Type' => 'text/html']),
            'emdel.kz/protocols/view/*' => Http::response('<h1>ФП</h1>', 200, ['Content-Type' => 'text/html']),
        ]);

        $dir = sys_get_temp_dir().'/cardio-samples-'.uniqid();

        $this->artisan('cardio:fetch-samples', ['--dir' => $dir])->assertSuccessful();

        $manifest = json_decode(File::get($dir.'/manifest.json'), true);
        $urls = array_column($manifest, 'url');

        $this->assertContains('https://kazcts.kz/storage/app/media/KP/1.pdf', $urls);
        $this->assertContains('https://endovascular.kz/ru/rekomendatsii/klinicheskie-protokoly-mz-rk/ibs-stabilnaya/', $urls);
        $this->assertContains('https://emdel.kz/protocols/view/?slug=fp-1&x=1', $urls);
        $this->assertCount(2, glob($dir.'/kazcts/item-*.pdf'));
        $this->assertFileExists($dir.'/emdel/list-1.html');

        File::deleteDirectory($dir);
    }
}
