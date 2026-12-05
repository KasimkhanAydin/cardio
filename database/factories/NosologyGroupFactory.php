<?php

namespace Database\Factories;

use App\Models\NosologyGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NosologyGroup>
 */
class NosologyGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => $this->faker->unique()->slug(2),
            'name' => $this->faker->words(3, true),
            'icd_prefixes' => [],
            'keywords' => [],
            'sort' => 0,
            'show_on_home' => false,
        ];
    }
}
