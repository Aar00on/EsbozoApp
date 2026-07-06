<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'concept' => fake()->randomElement([
                'Renta de oficina', 'Software y licencias', 'Servicios (luz/internet)',
                'Freelancers', 'Marketing', 'Equipo de cómputo', 'Papelería',
            ]),
            'amount' => fake()->randomFloat(2, 50, 5000),
            'date' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
