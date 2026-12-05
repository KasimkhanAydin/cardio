<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\ProtocolVersion;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProtocolVersion>
 */
class ProtocolVersionFactory extends Factory
{
    public function definition(): array
    {
        $text = $this->faker->paragraphs(3, true);

        return [
            'protocol_id' => Protocol::factory(),
            'source_id' => Source::factory(),
            'title' => 'Протокол '.$this->faker->words(3, true),
            'source_url' => $this->faker->url().'/protocol.pdf',
            'mime_type' => 'application/pdf',
            'content_hash' => hash('sha256', $text),
            'text' => $text,
            'year' => $this->faker->numberBetween(2018, 2026),
            'fetched_at' => now(),
        ];
    }
}
