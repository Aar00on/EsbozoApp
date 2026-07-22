<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\Index;
use App\Models\Alert;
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
    }

    public function test_a_non_admin_moving_a_card_notifies_every_admin(): void
    {
        $user = User::factory()->create(['name' => 'Empleado Prueba']);
        $admin1 = User::factory()->create(['role' => 'admin']);
        $admin2 = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Proyecto Notificable']);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Completado');

        $this->assertDatabaseHas('alerts', [
            'user_id' => $admin1->id,
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
        $this->assertDatabaseHas('alerts', [
            'user_id' => $admin2->id,
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
        $this->assertStringContainsString('Empleado Prueba', Alert::where('user_id', $admin1->id)->firstOrFail()->body);
    }

    public function test_an_admin_moving_a_card_does_not_notify_anyone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $project->assignedUsers()->attach($admin->id);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('moverColumna', $project->id, 'Completado');

        // Project::factory() encadena la creación de un Client, que dispara
        // su propia alert global ('cliente_nuevo') vía ClientObserver — no
        // relacionada con moverColumna. Se verifica específicamente que NO
        // se creó la alert de "movimiento de tarjeta" (tipo
        // 'cambios_solicitados', ver Tablero\Index::moverColumna()).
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
}
