<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_total_clientes_matches_the_real_count(): void
    {
        $user = User::factory()->create();
        Client::factory()->count(5)->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('totalClientes', 5);
    }

    public function test_clientes_variacion_is_hidden_without_a_previous_month_baseline(): void
    {
        $user = User::factory()->create();
        // Todos los clientes creados "ahora": sin ningún cliente anterior a
        // este mes, no hay dato previo real — la flecha debe ocultarse
        // (null), nunca mostrar 0% o infinito.
        Client::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('clientesVariacion', null);
    }

    public function test_clientes_variacion_is_computed_when_a_previous_month_baseline_exists(): void
    {
        $user = User::factory()->create();

        // 2 clientes "del mes pasado" (baseline) + 1 nuevo este mes: 3 total
        // vs 2 previos => +50%.
        Client::factory()->count(2)->create()->each(
            fn (Client $client) => $client->forceFill(['created_at' => now()->subMonthsNoOverflow(2)])->saveQuietly()
        );
        Client::factory()->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('clientesVariacion', ['value' => 50.0, 'up' => true]);
    }

    public function test_proyectos_activos_only_counts_en_progreso_y_revision(): void
    {
        $user = User::factory()->create();

        $enProgreso = $this->projectWithProgress(50);
        $enRevision = Project::factory()->create(['in_review' => true, 'due_date' => now()->addMonth()]);
        $this->completeMilestones($enRevision, completed: 1, total: 2);
        $completado = $this->projectWithProgress(100);
        $atrasado = Project::factory()->create(['due_date' => now()->subWeek()]);
        $this->completeMilestones($atrasado, completed: 1, total: 2);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        $component->assertViewHas('proyectosActivosCount', 2);
        $component->assertViewHas('proyectosActivos', function ($proyectos) use ($enProgreso, $enRevision, $completado, $atrasado) {
            $ids = $proyectos->pluck('id')->all();

            return in_array($enProgreso->id, $ids, true)
                && in_array($enRevision->id, $ids, true)
                && ! in_array($completado->id, $ids, true)
                && ! in_array($atrasado->id, $ids, true);
        });
    }

    public function test_proyectos_activos_are_sorted_by_soonest_due_date_first(): void
    {
        $user = User::factory()->create();

        $lejano = $this->projectWithProgress(50, dueDate: now()->addMonths(3));
        $cercano = $this->projectWithProgress(50, dueDate: now()->addWeek());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('proyectosActivos', fn ($proyectos) => $proyectos->pluck('id')->all() === [$cercano->id, $lejano->id]);
    }

    public function test_pagos_pendientes_sums_only_pendiente_y_vencida(): void
    {
        $user = User::factory()->create();

        $this->invoiceWithTotal('pendiente', 100);
        $this->invoiceWithTotal('vencida', 50);
        $this->invoiceWithTotal('pagada', 999);
        $this->invoiceWithTotal('anulada', 999);

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('pagosPendientes', 150.0);
    }

    public function test_ingresos_mensuales_solo_suma_facturas_pagadas_del_mes_actual(): void
    {
        $user = User::factory()->create();

        $this->invoiceWithTotal('pagada', 200, issueDate: now());
        $this->invoiceWithTotal('pagada', 100, issueDate: now()->subMonthNoOverflow());
        $this->invoiceWithTotal('pendiente', 500, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('ingresosMensuales', 200.0)
            ->assertViewHas('ingresosVariacion', ['value' => 100.0, 'up' => true]);
    }

    public function test_ingresos_variacion_is_hidden_without_previous_month_revenue(): void
    {
        $user = User::factory()->create();

        $this->invoiceWithTotal('pagada', 200, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('ingresosVariacion', null);
    }

    public function test_facturas_cobradas_returns_only_the_latest_4_paid_by_issue_date(): void
    {
        $user = User::factory()->create();

        $viejas = collect(range(1, 5))->map(
            fn (int $i) => $this->invoiceWithTotal('pagada', 10, issueDate: now()->subDays(10 + $i))
        );
        $masReciente = $this->invoiceWithTotal('pagada', 10, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('facturasCobradas', function ($facturas) use ($masReciente) {
                return $facturas->count() === 4
                    && $facturas->first()->is($masReciente)
                    && $facturas->every(fn ($f) => $f->status === 'pagada');
            });
    }

    public function test_facturas_pendientes_por_cobrar_excludes_pagada_and_anulada(): void
    {
        $user = User::factory()->create();

        $pendiente = $this->invoiceWithTotal('pendiente', 10, issueDate: now());
        $this->invoiceWithTotal('pagada', 10, issueDate: now());
        $this->invoiceWithTotal('anulada', 10, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('facturasPendientesPorCobrar', function ($facturas) use ($pendiente) {
                return $facturas->count() === 1 && $facturas->first()->is($pendiente);
            });
    }

    private function projectWithProgress(int $progress, ?Carbon $dueDate = null): Project
    {
        $project = Project::factory()->create(['due_date' => $dueDate ?? now()->addMonth()]);
        $total = 4;
        $completed = (int) round($progress / 100 * $total);
        $this->completeMilestones($project, $completed, $total);

        return $project;
    }

    private function completeMilestones(Project $project, int $completed, int $total): void
    {
        for ($i = 0; $i < $total; $i++) {
            Milestone::factory()->create([
                'project_id' => $project->id,
                'position' => $i,
                'is_completed' => $i < $completed,
            ]);
        }
    }

    private function invoiceWithTotal(string $status, float $total, ?Carbon $issueDate = null): Invoice
    {
        $invoice = Invoice::factory()->create([
            'status' => $status,
            'issue_date' => $issueDate ?? now(),
        ]);

        InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'quantity' => 1,
            'unit_price' => $total,
            'line_total' => $total,
        ]);

        return $invoice->fresh();
    }
}
