<?php

namespace Database\Factories;

use App\Enums\LegalActStatus;
use App\Enums\LegalActType;
use App\Models\LegalAct;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalAct>
 */
class LegalActFactory extends Factory
{
    public function definition(): array
    {
        return [
            'source_id' => Source::factory(),
            'title' => 'Об утверждении '.$this->faker->unique()->words(4, true),
            'act_type' => LegalActType::Order,
            'number' => (string) $this->faker->numberBetween(1, 999),
            'adopted_at' => $this->faker->date(),
            'status' => LegalActStatus::Active,
            'external_id' => $this->faker->unique()->bothify('V##########'),
            'source_url' => $this->faker->url(),
        ];
    }
}
