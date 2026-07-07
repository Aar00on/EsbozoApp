<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    // OJO: a propósito NO usamos WithoutModelEvents aquí. Los observers
    // (progreso de proyecto, estado de deuda del cliente, autogeneración de
    // código de factura, line_total/total) son los que dejan los datos demo
    // consistentes; si se desactivan los eventos, el seed queda con
    // progress/status/total en 0 o en blanco.

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = $this->seedUsers();
        $clients = $this->seedClients();
        $this->seedProjects($clients);
        $this->seedInvoices($clients);
        $this->seedExpenses();
        $this->seedAlerts($admin);
    }

    /**
     * Usuario admin (identidad fija, password por env) + 1 usuario rol user.
     * updateOrCreate por email para que sea seguro repetir el seed.
     */
    private function seedUsers(): User
    {
        // Default "fuerte" solo para desarrollo local; en cualquier entorno
        // real se debe definir ESBOZO_SEED_PASSWORD explícitamente.
        $password = env('ESBOZO_SEED_PASSWORD', 'Esbozo!Seed-2026#Dev');

        $admin = User::updateOrCreate(
            ['email' => 'will@esbozo.app'],
            [
                'name' => 'Will',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'role' => 'admin',
                'status' => 'activo',
                'notify_email' => true,
                'notify_app' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'ana@esbozo.app'],
            [
                'name' => 'Ana Martínez',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'role' => 'user',
                'status' => 'activo',
                'notify_email' => true,
                'notify_app' => true,
            ]
        );

        return $admin;
    }

    /**
     * ~12 clientes con estados variados (incluye 2 VIP e inactivos manuales).
     * Los "con_deuda" no se fuerzan aquí: salen naturalmente al asignarles
     * facturas pendiente/vencida en seedInvoices() (Client::recalculateStatus()).
     *
     * @return array<int, Client>
     */
    private function seedClients(): array
    {
        $clients = [];

        // 2 VIP.
        $clients[] = Client::factory()->vip()->create(['name' => 'Grupo Bienestar VIP']);
        $clients[] = Client::factory()->vip()->create(['name' => 'Constructora Alameda VIP']);

        // 2 inactivos manuales (no deben recibir facturas pendiente/vencida).
        $clients[] = Client::factory()->inactivo()->create();
        $clients[] = Client::factory()->inactivo()->create();

        // 8 activos "normales" — algunos terminarán con_deuda en seedInvoices().
        for ($i = 0; $i < 8; $i++) {
            $clients[] = Client::factory()->create();
        }

        return $clients;
    }

    /**
     * ~10 proyectos con hitos en distintos avances, incluyendo al menos 1
     * Atrasado real (due_date pasada + progreso < 100) y 1 en Revisión.
     *
     * @param  array<int, Client>  $clients
     */
    private function seedProjects(array $clients): void
    {
        // 1) Atrasado real: due_date pasada, progreso incompleto (2/4 hitos).
        $atrasado = Project::factory()->atrasado()->create([
            'client_id' => $clients[array_rand($clients)]->id,
            'name' => 'Rediseño de marca — entrega vencida',
        ]);
        $this->seedMilestones($atrasado, completed: 2, total: 4);

        // 2) En revisión: due_date futura, in_review = true.
        $enRevision = Project::factory()->enRevision()->create([
            'client_id' => $clients[array_rand($clients)]->id,
            'name' => 'Landing page — en revisión de cliente',
            'due_date' => now()->addMonth(),
        ]);
        $this->seedMilestones($enRevision, completed: 3, total: 5);

        // 3) Pendiente: 0 hitos completados.
        $pendiente = Project::factory()->create([
            'client_id' => $clients[array_rand($clients)]->id,
            'due_date' => now()->addMonth(),
        ]);
        $this->seedMilestones($pendiente, completed: 0, total: 3);

        // 4) Completado: todos los hitos completados.
        $completado = Project::factory()->create([
            'client_id' => $clients[array_rand($clients)]->id,
            'due_date' => now()->addWeek(),
        ]);
        $this->seedMilestones($completado, completed: 4, total: 4);

        // 5-10: seis proyectos "en progreso" con avances variados.
        $avances = [
            [1, 3], [2, 5], [3, 6], [1, 4], [2, 3], [4, 5],
        ];

        foreach ($avances as [$completed, $total]) {
            $project = Project::factory()->create([
                'client_id' => $clients[array_rand($clients)]->id,
                'due_date' => now()->addWeeks(random_int(2, 10)),
            ]);
            $this->seedMilestones($project, $completed, $total);
        }
    }

    private function seedMilestones(Project $project, int $completed, int $total): void
    {
        for ($i = 0; $i < $total; $i++) {
            Milestone::factory()->create([
                'project_id' => $project->id,
                'title' => 'Hito '.($i + 1),
                'position' => $i,
                'is_completed' => $i < $completed,
            ]);
        }
    }

    /**
     * ~15 facturas cubriendo los 5 estados del enum. Las pendiente/vencida se
     * asignan a un par de clientes "normales" (no a los inactivos manuales)
     * para que Client::recalculateStatus() los deje en con_deuda de forma
     * natural, ejercitando el observer real.
     *
     * @param  array<int, Client>  $clients
     */
    private function seedInvoices(array $clients): void
    {
        // Clientes 4..11 son los "normales" (índices 4 a 11 en seedClients());
        // usamos un par de ellos para la demo de deuda.
        $deudores = [$clients[4], $clients[5]];

        // 2 pendientes (con_deuda para deudores[0]).
        $this->invoiceWithItems($deudores[0], 'pendiente', ['due_date' => now()->addWeeks(2)]);
        $this->invoiceWithItems($deudores[0], 'pendiente', ['due_date' => now()->addWeeks(3)]);

        // 2 vencidas (con_deuda para deudores[1]).
        $this->invoiceWithItems($deudores[1], 'vencida', ['due_date' => now()->subWeeks(2)]);
        $this->invoiceWithItems($deudores[1], 'vencida', ['due_date' => now()->subWeek()]);

        // 5 pagadas, repartidas entre varios clientes.
        for ($i = 0; $i < 5; $i++) {
            $this->invoiceWithItems($clients[($i + 2) % count($clients)], 'pagada');
        }

        // 3 en_progreso.
        for ($i = 0; $i < 3; $i++) {
            $this->invoiceWithItems($clients[($i + 6) % count($clients)], 'en_progreso');
        }

        // 3 anuladas.
        for ($i = 0; $i < 3; $i++) {
            $this->invoiceWithItems($clients[($i + 9) % count($clients)], 'anulada');
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function invoiceWithItems(Client $client, string $status, array $overrides = []): Invoice
    {
        $invoice = Invoice::factory()->create(array_merge([
            'client_id' => $client->id,
            'status' => $status,
        ], $overrides));

        $itemCount = random_int(1, 3);

        for ($i = 0; $i < $itemCount; $i++) {
            InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);
        }

        return $invoice;
    }

    /**
     * Egresos del mes actual.
     */
    private function seedExpenses(): void
    {
        Expense::factory(6)->create([
            'date' => fn () => now()->startOfMonth()->addDays(random_int(0, now()->day - 1)),
        ]);
    }

    /**
     * Alerts variadas: globales, personales, leídas y sin leer.
     */
    private function seedAlerts(User $admin): void
    {
        Alert::factory()->global()->create([
            'title' => 'Nueva solicitud de proyecto',
            'type' => 'nueva_solicitud',
        ]);

        Alert::factory()->global()->create([
            'title' => 'Cliente nuevo registrado',
            'type' => 'cliente_nuevo',
        ]);

        Alert::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Pago pendiente de factura',
            'type' => 'pago_pendiente',
        ]);

        Alert::factory()->leida()->create([
            'user_id' => $admin->id,
            'title' => 'Proyecto retrasado',
            'type' => 'proyecto_retrasado',
        ]);

        Alert::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Entrega próxima esta semana',
            'type' => 'entrega_proxima',
        ]);

        Alert::factory()->leida()->create([
            'user_id' => $admin->id,
            'title' => 'Pago recibido',
            'type' => 'pago_recibido',
        ]);

        Alert::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Cambios solicitados por el cliente',
            'type' => 'cambios_solicitados',
        ]);

        Alert::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Proyecto aprobado',
            'type' => 'proyecto_aprobado',
        ]);

        Alert::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Feedback de cliente',
            'type' => 'feedback',
        ]);
    }
}
