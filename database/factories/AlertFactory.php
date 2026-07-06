<?php

namespace Database\Factories;

use App\Models\Alert;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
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
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'type' => fake()->randomElement([
                'pago_pendiente',
                'proyecto_retrasado',
                'nueva_solicitud',
                'entrega_proxima',
                'feedback',
                'pago_recibido',
                'cambios_solicitados',
                'cliente_nuevo',
                'proyecto_aprobado',
            ]),
            'related_type' => null,
            'related_id' => null,
            'read_at' => null,
        ];
    }

    /**
     * Alerta global (para todos los usuarios).
     */
    public function global(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }

    /**
     * Alerta ya leída.
     */
    public function leida(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => now(),
        ]);
    }
}
