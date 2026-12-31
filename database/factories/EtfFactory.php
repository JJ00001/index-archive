<?php

namespace Database\Factories;

use App\Models\Etf;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Etf>
 */
class EtfFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' ETF',
            'ticker' => strtoupper(fake()->lexify('????')),
            'sec_series_id' => fake()->unique()->numerify('S#########'),
        ];
    }

    public function urth(): static
    {
        return $this->state([
            'name' => 'iShares MSCI World ETF',
            'ticker' => 'URTH',
            'sec_series_id' => 'S000035395',
        ]);
    }
}
