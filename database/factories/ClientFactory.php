<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'country' => fake()->country(),
            'type' => fake()->randomElement(['corporativo', 'particular', 'otro']),
            'status' => 'activo',
            'manual_status' => 'activo',
            'is_vip' => false,
            'notes' => null,
        ];
    }

    /**
     * Cliente VIP.
     */
    public function vip(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_vip' => true,
        ]);
    }

    /**
     * Cliente inactivo (manual, sin deuda).
     */
    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactivo',
            'manual_status' => 'inactivo',
        ]);
    }

    /**
     * Cliente con deuda (estado forzado, no manual).
     */
    public function conDeuda(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'con_deuda',
        ]);
    }
}
