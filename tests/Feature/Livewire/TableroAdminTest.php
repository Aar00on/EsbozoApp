<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Proyectos\TableroAdmin;
use App\Models\Board;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableroAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('proyectos.tablero'))->assertRedirect(route('login'));
    }

    public function test_non_admin_gets_a_real_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('proyectos.tablero'))->assertForbidden();
    }

    public function test_lists_all_projects_regardless_of_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unassigned = Project::factory()->create();
        $otroEmpleado = User::factory()->create();
        $assignedToOther = Project::factory()->create();
        $assignedToOther->assignedUsers()->attach($otroEmpleado->id);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->assertViewHas('proyectos', function ($proyectos) use ($unassigned, $assignedToOther) {
                $ids = $proyectos->pluck('id')->all();

                return in_array($unassigned->id, $ids, true) && in_array($assignedToOther->id, $ids, true);
            });
    }

    public function test_archived_projects_are_excluded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activo = Project::factory()->create();
        $archivado = Project::factory()->create(['archived_at' => now()]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->assertViewHas('proyectos', function ($proyectos) use ($activo, $archivado) {
                $ids = $proyectos->pluck('id')->all();

                return in_array($activo->id, $ids, true) && ! in_array($archivado->id, $ids, true);
            });
    }

    public function test_crear_tablero_adds_a_new_board(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->set('nuevoTableroNombre', 'Campaña Q3')
            ->call('crearTablero');

        $this->assertDatabaseHas('boards', ['name' => 'Campaña Q3']);
    }

    public function test_renombrar_tablero_updates_the_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $board = Board::factory()->create(['name' => 'Viejo Nombre']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('renombrarTablero', $board->id, 'Nuevo Nombre');

        $this->assertSame('Nuevo Nombre', $board->fresh()->name);
    }

    public function test_filtering_by_board_only_shows_its_projects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $boardA = Board::factory()->create();
        $boardB = Board::factory()->create();
        $projectA = Project::factory()->create(['board_id' => $boardA->id]);
        $projectB = Project::factory()->create(['board_id' => $boardB->id]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->set('boardIdFiltro', (string) $boardA->id)
            ->assertViewHas('proyectos', function ($proyectos) use ($projectA, $projectB) {
                $ids = $proyectos->pluck('id')->all();

                return in_array($projectA->id, $ids, true) && ! in_array($projectB->id, $ids, true);
            });
    }

    public function test_proyectos_por_estado_chart_is_shown_here_too(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('proyectos.tablero'))->assertSeeText('Proyectos por estado');
    }

    public function test_lists_employee_quick_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create(['name' => 'Empleado Directo']);

        $this->actingAs($admin)->get(route('proyectos.tablero'))->assertSeeText('Empleado Directo');
    }
}
