<?php

namespace Database\Factories;

use App\Models\EquitySnapshot;
use App\Models\Etf;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquitySnapshot>
 */
class EquitySnapshotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'etf_id' => Etf::factory(),
            'report_date' => fake()->date(),
            'accession_number' => fake()->unique()->numerify('##########-##-######'),
        ];
    }
}
