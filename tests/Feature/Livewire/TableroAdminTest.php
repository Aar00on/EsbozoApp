<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Proyectos\TableroAdmin;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Client;
use App\Models\Invoice;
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

    public function test_crear_columna_adds_a_new_board_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->set('nuevaColumnaNombre', 'Backlog')
            ->set('nuevaColumnaColor', 'blue')
            ->call('crearColumna');

        $this->assertDatabaseHas('board_columns', ['name' => 'Backlog', 'color' => 'blue']);
    }

    public function test_crear_columna_can_use_a_free_hex_color(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->set('nuevaColumnaNombre', 'Ideas')
            ->set('nuevaColumnaHex', '#abcdef')
            ->call('crearColumna');

        $this->assertDatabaseHas('board_columns', ['name' => 'Ideas', 'hex_color' => '#abcdef']);
    }

    public function test_cambiar_color_hex_columna_sets_the_free_color(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create(['hex_color' => null]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('cambiarColorHexColumna', $columna->id, '#112233');

        $this->assertSame('#112233', $columna->fresh()->hex_color);
    }

    public function test_cambiar_color_columna_clears_any_previous_hex_color(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create(['color' => 'blue', 'hex_color' => '#112233']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('cambiarColorColumna', $columna->id, 'emerald');

        $fresh = $columna->fresh();
        $this->assertSame('emerald', $fresh->color);
        $this->assertNull($fresh->hex_color);
    }

    public function test_renombrar_columna_updates_the_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create(['name' => 'Viejo']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('renombrarColumna', $columna->id, 'Nuevo');

        $this->assertSame('Nuevo', $columna->fresh()->name);
    }

    public function test_toggle_columna_de_cierre_flips_the_flag(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create(['is_closing_column' => false]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('toggleColumnaDeCierre', $columna->id);

        $this->assertTrue($columna->fresh()->is_closing_column);
    }

    public function test_eliminar_columna_also_soft_deletes_its_cards(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('eliminarColumna', $columna->id);

        $this->assertDatabaseMissing('board_columns', ['id' => $columna->id]);
        $this->assertSoftDeleted('cards', ['id' => $card->id]);
    }

    public function test_crear_tarjeta_suelta_opens_the_card_modal_preselecting_the_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('crearTarjetaSuelta', $columna->id)
            ->assertSet('showCardModal', true)
            ->assertSet('preselectedBoardColumnId', $columna->id);
    }

    public function test_mover_tarjeta_suelta_updates_its_column_and_marks_completed_when_closing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $origen = BoardColumn::factory()->create();
        $destino = BoardColumn::factory()->create(['is_closing_column' => true]);
        $card = Card::factory()->create(['board_column_id' => $origen->id]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('moverTarjetaSuelta', $card->id, $destino->id);

        $fresh = $card->fresh();
        $this->assertSame($destino->id, $fresh->board_column_id);
        $this->assertNotNull($fresh->completed_at);
    }

    public function test_eliminar_tarjeta_soft_deletes_a_standalone_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create();

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('confirmarEliminarTarjeta', 'card', $card->id)
            ->assertSet('showDeleteTarjetaModal', true)
            ->call('eliminarTarjeta');

        $this->assertSoftDeleted('cards', ['id' => $card->id]);
    }

    public function test_eliminar_tarjeta_soft_deletes_any_project_regardless_of_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('confirmarEliminarTarjeta', 'proyecto', $project->id)
            ->call('eliminarTarjeta');

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_archivar_tarjeta_archives_any_completed_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['completed_at' => now()]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('archivarTarjeta', 'proyecto', $project->id);

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_archived_projects_are_excluded_from_the_admin_board(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activo = Project::factory()->create();
        $archivado = Project::factory()->create(['completed_at' => now(), 'archived_at' => now()]);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->assertViewHas('columnas', function ($columnas) use ($activo, $archivado) {
                $ids = $columnas->flatten()->pluck('id')->all();

                return in_array($activo->id, $ids, true) && ! in_array($archivado->id, $ids, true);
            });
    }

    public function test_marcar_facturable_adds_any_project_to_its_clients_draft_invoice(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'name' => 'Campaña de lanzamiento']);

        Livewire::actingAs($admin)
            ->test(TableroAdmin::class)
            ->call('marcarFacturable', 'proyecto', $project->id);

        $invoice = Invoice::where('client_id', $client->id)->where('status', 'borrador')->firstOrFail();
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Campaña de lanzamiento',
        ]);
    }
}
