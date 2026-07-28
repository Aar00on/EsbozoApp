<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\CardActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardActivityLog>
 */
class CardActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'card_id' => Card::factory(),
            'user_id' => User::factory(),
            'description' => fake()->sentence(),
        ];
    }
}
