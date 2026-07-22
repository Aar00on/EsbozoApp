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

    public function test_admin_sees_all_projects_regardless_of_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unassigned = Project::factory()->create(['progress' => 0]);
        $otroEmpleado = User::factory()->create();
        $assignedToOther = Project::factory()->create(['progress' => 100]);
        $assignedToOther->assignedUsers()->attach($otroEmpleado->id);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->assertViewHas('columnas', function ($columnas) use ($unassigned, $assignedToOther) {
                $ids = $columnas->flatten()->pluck('id')->all();

                return in_array($unassigned->id, $ids, true) && in_array($assignedToOther->id, $ids, true);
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
            ->assertViewHas('columnas', function ($columnas) use ($projectA, $projectB) {
                $ids = $columnas->flatten()->pluck('id')->all();

                return in_array($projectA->id, $ids, true) && ! in_array($projectB->id, $ids, true);
            });
    }

    public function test_mover_columna_updates_any_project_without_assignment_check(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['progress' => 0, 'in_review' => false]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('moverColumna', $project->id, 'Completado');

        $this->assertSame(100, $project->fresh()->progress);
    }

    public function test_proyectos_por_estado_chart_is_shown_here_too(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('proyectos.tablero'))->assertSeeText('Proyectos por estado');
    }
}
