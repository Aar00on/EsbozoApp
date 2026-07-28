<?php

namespace Database\Factories;

use App\Models\OverheadExpense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OverheadExpense>
 */
class OverheadExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'internet' => 1.70,
            'luz' => 2.23,
            'oficina' => 12.77,
            'created_by' => null,
        ];
    }
}
