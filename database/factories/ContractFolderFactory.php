<?php

namespace Database\Factories;

use App\Models\ContractFolder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractFolder>
 */
class ContractFolderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'created_by' => null,
        ];
    }
}
