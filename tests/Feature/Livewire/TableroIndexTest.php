<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\Index;
use App\Models\Alert;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableroIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('tablero.index'))->assertRedirect(route('login'));
    }

    public function test_a_user_sees_their_own_assigned_projects_bucketed_by_column(): void
    {
        $user = User::factory()->create();
        $pendiente = Project::factory()->create(['progress' => 0, 'in_review' => false]);
        $enProgreso = Project::factory()->create(['progress' => 40, 'in_review' => false]);
        $revision = Project::factory()->create(['progress' => 40, 'in_review' => true]);
        $completado = Project::factory()->create(['progress' => 100, 'in_review' => false]);
        $ajeno = Project::factory()->create();

        foreach ([$pendiente, $enProgreso, $revision, $completado] as $project) {
            $project->assignedUsers()->attach($user->id);
        }

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('columnas', function ($columnas) use ($pendiente, $enProgreso, $revision, $completado, $ajeno) {
                return $columnas['Pendiente']->pluck('id')->contains($pendiente->id)
                    && $columnas['En progreso']->pluck('id')->contains($enProgreso->id)
                    && $columnas['Revisión']->pluck('id')->contains($revision->id)
                    && $columnas['Completado']->pluck('id')->contains($completado->id)
                    && ! $columnas->flatten()->pluck('id')->contains($ajeno->id);
            });
    }

    public function test_shows_the_board_owners_avatar_when_set(): void
    {
        $user = User::factory()->create(['avatar_path' => 'avatars/foto.jpg']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('avatars/foto.jpg', false);
    }

    public function test_falls_back_to_an_initial_when_the_board_owner_has_no_avatar(): void
    {
        $user = User::factory()->create(['name' => 'Zoe Diseñadora', 'avatar_path' => null]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('Z');
    }

    public function test_a_non_admin_cannot_view_another_users_board(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('tablero.index', $otherUser))
            ->assertForbidden();
    }

    public function test_an_admin_can_view_another_users_board(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['name' => 'Empleado Uno']);

        $this->actingAs($admin)
            ->get(route('tablero.index', $employee))
            ->assertOk()
            ->assertSeeLivewire(Index::class);
    }

    public function test_moving_a_card_to_pendiente_resets_progress_and_review(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 100, 'in_review' => false]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Pendiente');

        $project->refresh();
        $this->assertSame(0, $project->progress);
        $this->assertFalse($project->in_review);
    }

    public function test_moving_a_card_to_en_progreso_sets_a_midpoint_when_it_was_at_an_extreme(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 0, 'in_review' => false]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'En progreso');

        $this->assertSame(50, $project->fresh()->progress);
    }

    public function test_moving_a_card_to_en_progreso_keeps_existing_progress_if_already_mid_range(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 30, 'in_review' => true]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'En progreso');

        $project->refresh();
        $this->assertSame(30, $project->progress);
        $this->assertFalse($project->in_review);
    }

    public function test_moving_a_card_to_revision_sets_in_review_without_changing_progress(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 25, 'in_review' => false]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Revisión');

        $project->refresh();
        $this->assertSame(25, $project->progress);
        $this->assertTrue($project->in_review);
    }

    public function test_moving_a_card_to_completado_sets_progress_to_100(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 60, 'in_review' => true]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Completado');

        $project->refresh();
        $this->assertSame(100, $project->progress);
        $this->assertFalse($project->in_review);
        $this->assertNotNull($project->completed_at);
    }

    public function test_moving_a_card_out_of_completado_clears_completed_at(): void
    {
        // El widget "Meta Semanal" del escritorio cuenta por `completed_at`
        // (ver App\Livewire\Dashboard::metaSemanal) — si una tarjeta se
        // regresa de Completado, ya no debe seguir contando como completada.
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 100, 'in_review' => false, 'completed_at' => now()]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'En progreso');

        $this->assertNull($project->fresh()->completed_at);
    }

    public function test_moving_a_card_no_longer_notifies_admins(): void
    {
        // Brief: "que solo lleguen notificaciones al emitirse una factura...
        // no en cada movimiento o acción realizada" — antes esto notificaba
        // a todos los admins en cada movimiento; ahora solo queda el
        // historial de actividad (ver registrarActividad más abajo), sin
        // generar una Alert.
        $user = User::factory()->create(['name' => 'Empleado Prueba']);
        User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Proyecto Notificable']);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Completado');

        $this->assertSame(0, Alert::where('type', 'cambios_solicitados')->count());
        $this->assertDatabaseHas('project_activity_logs', [
            'project_id' => $project->id,
            'description' => 'Movió la tarjeta a "Completado".',
        ]);
    }

    public function test_an_admin_moving_a_card_does_not_notify_anyone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $project->assignedUsers()->attach($admin->id);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Completado');

        $this->assertSame(0, Alert::where('type', 'cambios_solicitados')->count());
    }

    public function test_cannot_move_a_project_not_assigned_to_the_board_owner(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 0]);
        // No se asigna el proyecto a $user.

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Completado');

        $this->assertSame(0, $project->fresh()->progress);
    }

    public function test_invalid_column_names_are_ignored(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['progress' => 42]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Columna Inventada');

        $this->assertSame(42, $project->fresh()->progress);
    }

    public function test_proyectos_por_estado_chart_is_not_shown_in_mi_tablero(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('tablero.index'))->assertDontSeeText('Proyectos por estado');
    }

    /**
     * Brief: "la barra de búsqueda y creación de proyectos para el
     * administrador" — igual que en Gestión de proyectos, el admin no debe
     * depender de entrar por ahí para buscar/crear; un empleado no-admin no
     * debe ver ninguno de los dos controles en su tablero.
     */
    public function test_search_bar_and_create_button_are_only_visible_to_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $this->actingAs($admin)->get(route('tablero.index'))
            ->assertSee('Buscar proyectos...')
            ->assertSeeText('Proyecto');
        $this->actingAs($user)->get(route('tablero.index'))
            ->assertDontSee('Buscar proyectos...');
    }

    public function test_search_filters_the_boards_cards_by_project_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $match = Project::factory()->create(['name' => 'Rediseño Web 2.0', 'progress' => 0]);
        $other = Project::factory()->create(['name' => 'Identity Branding', 'progress' => 0]);
        $match->assignedUsers()->attach($admin->id);
        $other->assignedUsers()->attach($admin->id);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('search', 'rediseño')
            ->assertViewHas('columnas', function ($columnas) use ($match, $other) {
                $ids = $columnas->flatten()->pluck('id')->all();

                return in_array($match->id, $ids, true) && ! in_array($other->id, $ids, true);
            });
    }

    public function test_crear_opens_the_project_form_modal_for_an_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('crear')
            ->assertSet('showFormModal', true);
    }

    public function test_crear_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('crear')
            ->assertForbidden();
    }

    public function test_board_columnas_only_shows_cards_assigned_to_the_board_owner(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        $mia = Card::factory()->create(['board_column_id' => $columna->id]);
        $mia->assignedUsers()->attach($user->id);

        Card::factory()->create(['board_column_id' => $columna->id]); // de otro usuario

        $ids = Livewire::actingAs($user)
            ->test(Index::class)
            ->instance()
            ->boardColumnas()
            ->first()
            ->cards
            ->pluck('id')
            ->all();

        $this->assertSame([$mia->id], $ids);
    }

    public function test_mover_tarjeta_suelta_requires_the_card_to_be_assigned_to_the_board_owner(): void
    {
        $user = User::factory()->create();
        $origen = BoardColumn::factory()->create();
        $destino = BoardColumn::factory()->create();
        $ajena = Card::factory()->create(['board_column_id' => $origen->id]); // sin asignar a $user

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverTarjetaSuelta', $ajena->id, $destino->id);

        $this->assertSame($origen->id, $ajena->fresh()->board_column_id);
    }

    public function test_crear_tarjeta_suelta_opens_the_card_modal(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('crearTarjetaSuelta', $columna->id)
            ->assertSet('showCardModal', true)
            ->assertSet('preselectedBoardColumnId', $columna->id);
    }

    public function test_eliminar_tarjeta_soft_deletes_a_standalone_card_assigned_to_the_owner(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create();
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminarTarjeta', 'card', $card->id)
            ->call('eliminarTarjeta');

        $this->assertSoftDeleted('cards', ['id' => $card->id]);
    }

    public function test_eliminar_tarjeta_ignores_a_standalone_card_not_assigned_to_the_owner(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create(); // de otro usuario

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminarTarjeta', 'card', $card->id)
            ->call('eliminarTarjeta');

        $this->assertNotSoftDeleted('cards', ['id' => $card->id]);
    }

    public function test_eliminar_tarjeta_soft_deletes_a_project_assigned_to_the_owner(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminarTarjeta', 'proyecto', $project->id)
            ->call('eliminarTarjeta');

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_marcar_facturable_adds_a_project_to_the_clients_draft_invoice(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'name' => 'Rediseño de marca', 'estimated_cost' => 300]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('marcarFacturable', 'proyecto', $project->id);

        $invoice = Invoice::where('client_id', $client->id)->where('status', 'borrador')->firstOrFail();
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Rediseño de marca',
        ]);
        $this->assertSame(300.0, (float) $invoice->fresh()->total);
    }

    public function test_marcar_facturable_adds_a_standalone_card_to_the_clients_draft_invoice(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $card = Card::factory()->create(['client_id' => $client->id, 'title' => 'Ajustes de landing']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('marcarFacturable', 'card', $card->id);

        $invoice = Invoice::where('client_id', $client->id)->where('status', 'borrador')->firstOrFail();
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Ajustes de landing',
        ]);
    }

    public function test_marcar_facturable_ignores_a_standalone_card_without_a_client(): void
    {
        $admin = User::factory()->admin()->create();
        $card = Card::factory()->create(['client_id' => null]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('marcarFacturable', 'card', $card->id);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_marcar_facturable_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarFacturable', 'proyecto', $project->id)
            ->assertForbidden();
    }

    public function test_archivar_tarjeta_hides_a_completed_project_from_the_active_board(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['completed_at' => now()]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('archivarTarjeta', 'proyecto', $project->id);

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_archivar_tarjeta_ignores_a_project_that_is_not_completed_yet(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['completed_at' => null]);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('archivarTarjeta', 'proyecto', $project->id);

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_archivar_tarjeta_archives_a_completed_standalone_card(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create(['completed_at' => now()]);
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('archivarTarjeta', 'card', $card->id);

        $this->assertNotNull($card->fresh()->archived_at);
    }

    public function test_archived_projects_are_excluded_from_the_active_board(): void
    {
        $user = User::factory()->create();
        $activo = Project::factory()->create();
        $activo->assignedUsers()->attach($user->id);
        $archivado = Project::factory()->create(['completed_at' => now(), 'archived_at' => now()]);
        $archivado->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('columnas', function ($columnas) use ($activo, $archivado) {
                $ids = $columnas->flatten()->pluck('id')->all();

                return in_array($activo->id, $ids, true) && ! in_array($archivado->id, $ids, true);
            });
    }

    public function test_archived_standalone_cards_are_excluded_from_the_active_board(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();
        $activa = Card::factory()->create(['board_column_id' => $columna->id]);
        $activa->assignedUsers()->attach($user->id);
        $archivada = Card::factory()->create(['board_column_id' => $columna->id, 'completed_at' => now(), 'archived_at' => now()]);
        $archivada->assignedUsers()->attach($user->id);

        $ids = Livewire::actingAs($user)
            ->test(Index::class)
            ->instance()
            ->boardColumnas()
            ->first()
            ->cards
            ->pluck('id')
            ->all();

        $this->assertContains($activa->id, $ids);
        $this->assertNotContains($archivada->id, $ids);
    }

    public function test_marcar_facturable_reuses_the_same_draft_invoice_for_a_second_card(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id]);
        $card = Card::factory()->create(['client_id' => $client->id]);

        $component = Livewire::actingAs($admin)->test(Index::class);
        $component->call('marcarFacturable', 'proyecto', $project->id);
        $component->call('marcarFacturable', 'card', $card->id);

        $this->assertSame(1, Invoice::where('client_id', $client->id)->where('status', 'borrador')->count());
    }
}
