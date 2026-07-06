<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issueDate = fake()->dateTimeBetween('-6 months', 'now');

        return [
            // No se fija `code` aquí a propósito: InvoiceObserver::creating()
            // lo autogenera (FAC-{YYYY}-{NNN}, secuencial por año) siempre
            // que venga en blanco, tanto en tests como en el seeder.
            'client_id' => Client::factory(),
            'client_name' => fake()->company(),
            'client_tax_id' => fake()->numerify('TAX-########'),
            'client_address' => fake()->streetAddress(),
            'client_city' => fake()->city(),
            'client_phone' => fake()->phoneNumber(),
            'client_email' => fake()->unique()->safeEmail(),
            'client_country' => fake()->country(),
            'issue_date' => $issueDate,
            'due_date' => fake()->dateTimeBetween($issueDate, '+2 months'),
            'payment_method' => fake()->randomElement(['transferencia', 'efectivo', 'tarjeta', 'otro']),
            'currency' => fake()->randomElement(['USD', 'MXN', 'COP', 'EUR']),
            'status' => 'pendiente',
            'total' => 0,
        ];
    }

    /**
     * Copia los datos de contacto del cliente asociado al snapshot de la
     * factura, para que los datos demo sean coherentes entre `clients` y
     * `invoices`. Solo aplica cuando el cliente viene indicado explícitamente
     * (seeders); si no, cada campo queda con su valor fake independiente.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Invoice $invoice) {
            if (! $invoice->client_id) {
                return;
            }

            $client = Client::find($invoice->client_id);

            if (! $client) {
                return;
            }

            $invoice->client_name = $client->name;
            $invoice->client_phone = $client->phone;
            $invoice->client_email = $client->email;
            $invoice->client_country = $client->country;
        });
    }

    public function pagada(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'pagada']);
    }

    public function pendiente(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'pendiente']);
    }

    public function vencida(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'vencida',
            'due_date' => fake()->dateTimeBetween('-2 months', '-1 day'),
        ]);
    }

    public function enProgreso(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'en_progreso']);
    }

    public function anulada(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'anulada']);
    }
}
