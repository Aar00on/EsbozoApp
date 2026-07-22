<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Reportes\Index;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Reportes (Fase 6b): verifica que las 4 gráficas + tarjetas de resumen
 * agreguen datos REALES (no solo que la vista renderice). Cada test arma un
 * escenario controlado y recalcula la cifra esperada de forma independiente
 * (no reutiliza la misma fórmula del componente bajo prueba).
 */
class ReportesIndexTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_ingresos_por_mes_suma_solo_facturas_pagadas_agrupadas_por_issue_date(): void
    {
        $this->login();
        $client = Client::factory()->create();

        $mesActual = now()->startOfMonth();
        $mesAnterior = now()->copy()->subMonthNoOverflow()->startOfMonth();

        // 2 pagadas en el mes actual (100 + 50 = 150).
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'issue_date' => $mesActual->copy()->addDays(2), 'total' => 100]);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'issue_date' => $mesActual->copy()->addDays(5), 'total' => 50]);

        // 1 pagada el mes anterior (200) — debe caer en un mes distinto.
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'issue_date' => $mesAnterior->copy()->addDays(1), 'total' => 200]);

        // 1 pendiente en el mes actual — NO debe contar (no es 'pagada').
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pendiente', 'issue_date' => $mesActual->copy()->addDays(3), 'total' => 999]);

        Livewire::test(Index::class)
            ->assertViewHas('ingresosPorMes', function (array $data) use ($mesActual, $mesAnterior) {
                $labels = $data['labels'];
                $values = $data['values'];

                $claveActual = array_search($mesActual->locale('es')->translatedFormat('M Y'), $labels, true);
                $claveAnterior = array_search($mesAnterior->locale('es')->translatedFormat('M Y'), $labels, true);

                return count($labels) === 12
                    && $claveActual !== false && (float) $values[$claveActual] === 150.0
                    && $claveAnterior !== false && (float) $values[$claveAnterior] === 200.0;
            });
    }

    public function test_ingresos_por_mes_ignora_facturas_fuera_de_la_ventana_de_12_meses(): void
    {
        $this->login();
        $client = Client::factory()->create();

        Invoice::factory()->create([
            'client_id' => $client->id,
            'status' => 'pagada',
            'issue_date' => now()->copy()->subMonths(13),
            'total' => 500,
        ]);

        Livewire::test(Index::class)
            ->assertViewHas('ingresosPorMes', fn (array $data) => array_sum($data['values']) === 0.0);
    }

    public function test_proyectos_por_estado_cuenta_segun_el_accessor_status_calculado(): void
    {
        $this->login();
        $client = Client::factory()->create();

        // Completado: progreso 100, sin due_date en el pasado.
        Project::factory()->create(['client_id' => $client->id, 'progress' => 100, 'due_date' => now()->addMonth(), 'in_review' => false]);
        // En progreso: progreso 50.
        Project::factory()->create(['client_id' => $client->id, 'progress' => 50, 'due_date' => now()->addMonth(), 'in_review' => false]);
        // Pendiente: progreso 0.
        Project::factory()->create(['client_id' => $client->id, 'progress' => 0, 'due_date' => now()->addMonth(), 'in_review' => false]);
        // Revisión: in_review true, due_date futura.
        Project::factory()->create(['client_id' => $client->id, 'progress' => 40, 'due_date' => now()->addMonth(), 'in_review' => true]);
        // Atrasado: due_date pasada, progreso incompleto.
        Project::factory()->create(['client_id' => $client->id, 'progress' => 30, 'due_date' => now()->subWeek(), 'in_review' => false]);

        Livewire::test(Index::class)
            ->assertViewHas('proyectosPorEstado', function (array $data) {
                $porLabel = array_combine($data['labels'], $data['values']);

                return $porLabel['Completado'] === 1
                    && $porLabel['En progreso'] === 1
                    && $porLabel['Pendiente'] === 1
                    && $porLabel['Revisión'] === 1
                    && $porLabel['Atrasado'] === 1;
            });
    }

    public function test_facturas_por_estado_cuenta_por_columna_status(): void
    {
        $this->login();
        $client = Client::factory()->create();

        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pendiente']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'vencida']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'anulada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'anulada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'en_progreso']);

        Livewire::test(Index::class)
            ->assertViewHas('facturasPorEstado', function (array $data) {
                $porLabel = array_combine($data['labels'], $data['values']);

                return $porLabel['Pagada'] === 2
                    && $porLabel['Pendiente'] === 1
                    && $porLabel['Vencida'] === 1
                    && $porLabel['Anulada'] === 2
                    && $porLabel['En progreso'] === 1;
            });
    }

    public function test_top_5_clientes_usa_total_facturado_y_excluye_anuladas(): void
    {
        $this->login();

        $clienteA = Client::factory()->create(['name' => 'Cliente A']);
        $clienteB = Client::factory()->create(['name' => 'Cliente B']);
        $clienteC = Client::factory()->create(['name' => 'Cliente C']);

        // A: 300 (pagada) — total_facturado esperado 300.
        Invoice::factory()->create(['client_id' => $clienteA->id, 'status' => 'pagada', 'total' => 300]);

        // B: 100 (pendiente) + 1000 (anulada, no debe contar) = 100.
        Invoice::factory()->create(['client_id' => $clienteB->id, 'status' => 'pendiente', 'total' => 100]);
        Invoice::factory()->create(['client_id' => $clienteB->id, 'status' => 'anulada', 'total' => 1000]);

        // C: sin facturas = 0.
        Invoice::factory()->create(['client_id' => $clienteC->id, 'status' => 'anulada', 'total' => 50]);

        // Confirma independientemente contra el accessor real (no se
        // reimplementa la fórmula del test, se verifica que coincide).
        $this->assertSame(300.0, $clienteA->fresh()->total_facturado);
        $this->assertSame(100.0, $clienteB->fresh()->total_facturado);
        $this->assertSame(0.0, $clienteC->fresh()->total_facturado);

        Livewire::test(Index::class)
            ->assertViewHas('topClientes', function (array $data) {
                $porLabel = array_combine($data['labels'], $data['values']);

                return $porLabel['Cliente A'] === 300.0
                    && $porLabel['Cliente B'] === 100.0
                    && $porLabel['Cliente C'] === 0.0
                    // Orden descendente por facturación.
                    && array_values($data['labels'])[0] === 'Cliente A';
            });
    }

    public function test_las_tarjetas_de_resumen_reflejan_cifras_reales(): void
    {
        $this->login();
        $client = Client::factory()->create(['name' => 'Cliente Rentable']);

        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'total' => 400]);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pendiente', 'total' => 100]);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'anulada', 'total' => 9999]);

        Expense::factory()->create(['amount' => 250]);
        Expense::factory()->create(['amount' => 50]);

        Livewire::test(Index::class)
            ->assertViewHas('resumen', function (array $resumen) {
                return $resumen['ingresosTotales'] === 400.0
                    && $resumen['totalFacturadoHistorico'] === 500.0 // 400 + 100, sin la anulada
                    && $resumen['clienteTopNombre'] === 'Cliente Rentable'
                    && (float) $resumen['egresosTotales'] === 300.0;
            });
    }

    public function test_la_pagina_renderiza_correctamente_para_un_usuario_autenticado(): void
    {
        $this->login();

        $response = $this->get(route('reportes.index'));

        $response->assertOk();
        $response->assertSeeText('Ingresos por mes');
        $response->assertSeeText('Facturas por estado');
        $response->assertSeeText('Top 5 clientes por facturación');
    }

    public function test_proyectos_por_estado_link_is_only_shown_to_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->get(route('reportes.index'))->assertSeeText('Proyectos por estado');
        $this->actingAs($user)->get(route('reportes.index'))->assertDontSeeText('Proyectos por estado');
    }
}
