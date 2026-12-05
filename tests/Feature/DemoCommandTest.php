<?php

namespace Tests\Feature;

use App\Models\LegalAct;
use App\Models\Protocol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_can_be_added_twice_and_removed(): void
    {
        $this->seed();

        $this->artisan('cardio:demo')->assertSuccessful();
        $this->artisan('cardio:demo')->assertSuccessful(); // повторный запуск не дублирует

        $this->assertSame(17, Protocol::query()->where('is_demo', true)->count());
        $this->assertSame(5, LegalAct::query()->where('is_demo', true)->count());
        $this->assertSame(1, Protocol::query()->whereNotNull('superseded_by_id')->count());
        $this->assertSame(0, Protocol::query()->whereNull('current_version_id')->count());

        $this->artisan('cardio:demo', ['--remove' => true])->assertSuccessful();

        $this->assertSame(0, Protocol::query()->count());
        $this->assertSame(0, LegalAct::query()->count());
    }

    public function test_real_protocols_are_not_touched_by_demo_removal(): void
    {
        $this->seed();
        $real = Protocol::factory()->create(['title' => 'Настоящий протокол']);

        $this->artisan('cardio:demo')->assertSuccessful();
        $this->artisan('cardio:demo', ['--remove' => true])->assertSuccessful();

        $this->assertTrue(Protocol::query()->whereKey($real->id)->exists());
    }
}
