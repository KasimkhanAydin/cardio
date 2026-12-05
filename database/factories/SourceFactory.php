<?php

namespace Database\Factories;

use App\Enums\SourceKind;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        $code = $this->faker->unique()->slug(2);

        return [
            'code' => $code,
            'name' => $code.'.kz',
            'base_url' => 'https://'.$code.'.kz/protocols',
            'driver' => $code,
            'kind' => SourceKind::Protocols,
            'priority' => 50,
            'is_official' => false,
            'is_active' => true,
        ];
    }
}
