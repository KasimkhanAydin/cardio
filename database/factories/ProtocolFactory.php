<?php

namespace Database\Factories;

use App\Enums\AgeGroup;
use App\Enums\ProtocolStatus;
use App\Enums\ProtocolType;
use App\Models\Protocol;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Protocol>
 */
class ProtocolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Протокол '.$this->faker->unique()->words(3, true),
            'type' => ProtocolType::DiagnosisTreatment,
            'age_group' => AgeGroup::Adult,
            'status' => ProtocolStatus::Active,
            'year' => $this->faker->numberBetween(2018, 2026),
            'first_seen_at' => now(),
            'last_checked_at' => now(),
        ];
    }

    public function outdated(): static
    {
        return $this->state(['status' => ProtocolStatus::Outdated]);
    }
}
