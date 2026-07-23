<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Proyectos\Index;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProyectosIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('proyectos.index'))->assertRedirect(route('login'));
    }

    public function test_lists_all_projects_by_default(): void
    {
        $user = User::factory()->admin()->create();
        Project::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    public function test_dashboard_q_query_param_preapplies_the_search_term(): void
    {
        $user = User::factory()->admin()->create();
        $match = Project::factory()->create(['name' => 'Rediseño Web 2.0']);
        Project::factory()->create(['name' => 'Identity Branding']);

        // Petición HTTP real (no simulada) al endpoint que usa el buscador
        // del Dashboard (Fase 3): confirma que #[Url(as: 'q')] realmente
        // hidrata $search desde la query string en el mount real, no solo
        // cuando se pasa como prop de test. No se afirma `assertDontSee`
        // sobre la página completa: las 5 tarjetas de "Proyectos por
        // estado" (admin-only) listan TODOS los proyectos a propósito, sin
        // filtrar por el buscador — el filtrado real de la tabla se verifica
        // con precisión más abajo vía `assertViewHas('projects', ...)`.
        $this->actingAs($user)
            ->get(route('proyectos.index', ['q' => 'Rediseño']))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Rediseño Web 2.0');

        Livewire::actingAs($user)
            ->test(Index::class, ['search' => 'Rediseño'])
            ->assertSet('search', 'Rediseño')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$match->id]);
    }

    public function test_buscador_filters_by_name_case_insensitively(): void
    {
        $user = User::factory()->admin()->create();
        $match = Project::factory()->create(['name' => 'Social Ads Pack']);
        Project::factory()->create(['name' => 'Logo Refresh']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'social ads')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$match->id]);
    }

    public function test_filtro_servicio_only_shows_projects_with_that_service(): void
    {
        $user = User::factory()->admin()->create();
        $web = Project::factory()->create(['service' => 'web']);
        Project::factory()->create(['service' => 'branding']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('servicio', 'web')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$web->id]);
    }

    public function test_filtro_cliente_only_shows_projects_of_that_client(): void
    {
        $user = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $ofClient = Project::factory()->create(['client_id' => $client->id]);
        Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('clienteId', (string) $client->id)
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$ofClient->id]);
    }

    public function test_filtro_rango_fecha_entrega_only_shows_projects_within_range(): void
    {
        $user = User::factory()->admin()->create();
        $inRange = Project::factory()->create(['due_date' => '2026-08-15']);
        Project::factory()->create(['due_date' => '2026-01-01']);
        Project::factory()->create(['due_date' => '2026-12-31']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('fechaDesde', '2026-08-01')
            ->set('fechaHasta', '2026-08-31')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$inRange->id]);
    }

    public function test_filtro_estado_atrasado_uses_the_project_status_accessor(): void
    {
        $user = User::factory()->admin()->create();
        $atrasado = Project::factory()->atrasado()->create();
        $enProgreso = Project::factory()->create(['due_date' => now()->addMonth(), 'progress' => 50]);

        $this->assertSame('Atrasado', $atrasado->fresh()->status);
        $this->assertSame('En progreso', $enProgreso->fresh()->status);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('estado', 'Atrasado')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$atrasado->id]);
    }

    public function test_limpiar_filtros_resets_all_filters_and_pagination(): void
    {
        $user = User::factory()->admin()->create();
        Project::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'algo')
            ->set('servicio', 'web')
            ->set('estado', 'Atrasado')
            ->set('clienteId', '1')
            ->set('fechaDesde', '2026-01-01')
            ->set('fechaHasta', '2026-12-31')
            ->call('limpiarFiltros')
            ->assertSet('search', '')
            ->assertSet('servicio', '')
            ->assertSet('estado', '')
            ->assertSet('clienteId', '')
            ->assertSet('fechaDesde', '')
            ->assertSet('fechaHasta', '')
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    public function test_eliminar_soft_deletes_the_project_and_removes_it_from_the_listing(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminar', $project->id)
            ->assertSet('showDeleteModal', true)
            ->call('eliminar')
            ->assertSet('showDeleteModal', false)
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 0);

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_a_non_admin_only_sees_projects_assigned_to_them(): void
    {
        $empleado = User::factory()->create();
        $asignado = Project::factory()->create();
        $ajeno = Project::factory()->create();
        $asignado->assignedUsers()->attach($empleado->id);

        Livewire::actingAs($empleado)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$asignado->id]);
    }

    public function test_an_admin_sees_every_project_regardless_of_assignment(): void
    {
        $admin = User::factory()->admin()->create();
        Project::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    public function test_proyectos_por_estado_cards_are_only_visible_to_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)->get(route('proyectos.index'))->assertSeeText('Proyectos por estado');
        $this->actingAs($user)->get(route('proyectos.index'))->assertDontSeeText('Proyectos por estado');
    }

    /**
     * Brief: la gráfica de "Proyectos por estado" se reemplazó por 5
     * tarjetas que listan los proyectos reales de cada estado (no solo un
     * conteo) — ver App\Livewire\Proyectos\Index::proyectosAgrupadosPorEstado().
     */
    public function test_proyectos_por_estado_agrupa_los_proyectos_reales_segun_el_accessor_status(): void
    {
        $admin = User::factory()->admin()->create();

        // Completado: progreso 100, sin due_date en el pasado.
        $completado = Project::factory()->create(['progress' => 100, 'due_date' => now()->addMonth(), 'in_review' => false]);
        // En progreso: progreso 50.
        $enProgreso = Project::factory()->create(['progress' => 50, 'due_date' => now()->addMonth(), 'in_review' => false]);
        // Pendiente: progreso 0.
        $pendiente = Project::factory()->create(['progress' => 0, 'due_date' => now()->addMonth(), 'in_review' => false]);
        // Revisión: in_review true, due_date futura.
        $revision = Project::factory()->create(['progress' => 40, 'due_date' => now()->addMonth(), 'in_review' => true]);
        // Atrasado: due_date pasada, progreso incompleto.
        $atrasado = Project::factory()->create(['progress' => 30, 'due_date' => now()->subWeek(), 'in_review' => false]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('proyectosAgrupadosPorEstado', function (array $agrupados) use ($completado, $enProgreso, $pendiente, $revision, $atrasado) {
                return array_keys($agrupados) === ['Atrasado', 'Revisión', 'Pendiente', 'En progreso', 'Completado']
                    && $agrupados['Completado']->pluck('id')->all() === [$completado->id]
                    && $agrupados['En progreso']->pluck('id')->all() === [$enProgreso->id]
                    && $agrupados['Pendiente']->pluck('id')->all() === [$pendiente->id]
                    && $agrupados['Revisión']->pluck('id')->all() === [$revision->id]
                    && $agrupados['Atrasado']->pluck('id')->all() === [$atrasado->id];
            });
    }

    public function test_proyectos_por_estado_shows_an_empty_state_for_a_status_with_no_projects(): void
    {
        $admin = User::factory()->admin()->create();
        Project::factory()->create(['progress' => 100, 'due_date' => now()->addMonth(), 'in_review' => false]);

        $this->actingAs($admin)
            ->get(route('proyectos.index'))
            ->assertSeeText('Sin proyectos aquí.');
    }
}
