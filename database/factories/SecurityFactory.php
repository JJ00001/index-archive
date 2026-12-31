<?php

namespace Database\Factories;

use App\Models\Security;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Security>
 */
class SecurityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'isin' => fake()->unique()->numerify('US##########'),
            'display_name' => fake()->company(),
        ];
    }

    public function apple(): static
    {
        return $this->state(['isin' => 'US0378331005', 'display_name' => 'Apple Inc']);
    }
}
