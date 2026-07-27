<?php

namespace Database\Factories;

use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usd_to_cop' => fake()->randomFloat(4, 3800, 4200),
            'usd_to_eur' => fake()->randomFloat(4, 0.85, 0.95),
            'usd_to_mxn' => fake()->randomFloat(4, 17, 20),
        ];
    }
}
