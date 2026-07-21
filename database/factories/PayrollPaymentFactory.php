<?php

namespace Database\Factories;

use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollPayment>
 */
class PayrollPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'concept' => 'Nómina '.fake()->monthName(),
            'amount' => fake()->randomFloat(2, 500, 5000),
            'payment_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'notes' => null,
        ];
    }
}
