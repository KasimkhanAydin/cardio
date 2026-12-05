<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_page_shows_services_and_reference_data(): void
    {
        Http::fake(['*/health' => Http::response(['status' => 'available'])]);
        $this->seed();

        $this->get('/status')
            ->assertOk()
            ->assertSee('PostgreSQL')
            ->assertSee('Meilisearch')
            ->assertSee('статус: available')
            ->assertSee('kazcts.kz')
            ->assertSee('Групп нозологий');
    }

    public function test_status_page_survives_unavailable_services(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);

        // С недоступным Meilisearch страница всё равно открывается и показывает ошибку.
        $this->get('/status')->assertOk()->assertSee('Ошибка');
    }
}
