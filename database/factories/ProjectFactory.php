<?php

namespace Database\Factories;

use App\Models\Board;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $orderDate = fake()->dateTimeBetween('-3 months', '-1 week');

        return [
            'name' => fake()->catchPhrase(),
            'client_id' => Client::factory(),
            // Mismo tablero "General" para todos por defecto — evita crear
            // un Board nuevo por cada proyecto de prueba (ruido en tests que
            // sí verifican tableros específicos).
            'board_id' => fn () => Board::firstOrCreate(['name' => 'General'])->id,
            'estimated_cost' => fake()->randomFloat(2, 500, 20000),
            'service' => fake()->randomElement(['branding', 'web', 'redes_sociales', 'app', 'ecommerce', 'otro']),
            'order_date' => $orderDate,
            'due_date' => fake()->dateTimeBetween($orderDate, '+3 months'),
            'description' => fake()->paragraph(),
            'in_review' => false,
            'progress' => 0,
        ];
    }

    /**
     * Proyecto marcado manualmente en revisión.
     */
    public function enRevision(): static
    {
        return $this->state(fn (array $attributes) => [
            'in_review' => true,
        ]);
    }

    /**
     * Proyecto con fecha de entrega ya pasada (para status Atrasado, siempre
     * que el progreso quede por debajo de 100).
     */
    public function atrasado(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_date' => fake()->dateTimeBetween('-4 months', '-2 months'),
            'due_date' => fake()->dateTimeBetween('-2 months', '-1 day'),
            'in_review' => false,
        ]);
    }
}
