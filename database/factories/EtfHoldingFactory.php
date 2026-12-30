<?php

namespace Database\Factories;

use App\Models\EquitySnapshot;
use App\Models\EtfHolding;
use App\Models\Security;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EtfHolding>
 */
class EtfHoldingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equity_snapshot_id' => EquitySnapshot::factory(),
            'security_id' => Security::factory(),
            'reported_weight' => fake()->numerify('0.0#############'),
        ];
    }
}
