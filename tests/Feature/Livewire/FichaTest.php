<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Proyectos\Ficha;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FichaTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $project = Project::factory()->create();

        $this->get(route('proyectos.show', $project))->assertRedirect(route('login'));
    }

    public function test_shows_the_project_general_info(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create(['name' => 'Identity Branding']);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->assertSee('Identity Branding')
            ->assertSee($project->client->name);
    }

    /**
     * Criterio de aceptación EXACTO del brief: marcar 13 de 20 hitos de un
     * proyecto de prueba debe mostrar 65% de progreso — verificado a través
     * de la UI Livewire (llamando al método público `toggleMilestone` que el
     * checkbox invoca), no reimplementando la fórmula del modelo.
     */
    public function test_marking_13_of_20_milestones_shows_65_percent_progress_through_the_ui(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create(['progress' => 0]);
        $milestones = Milestone::factory()->count(20)->create(['project_id' => $project->id]);

        $component = Livewire::actingAs($user)->test(Ficha::class, ['project' => $project]);

        foreach ($milestones->take(13) as $milestone) {
            $component->call('toggleMilestone', $milestone->id);
        }

        $component->assertSee('65%');
        $this->assertSame(65, $project->fresh()->progress);
    }

    public function test_toggling_a_milestone_updates_progress_reactively(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create(['progress' => 0]);
        $milestone = Milestone::factory()->create(['project_id' => $project->id]);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->call('toggleMilestone', $milestone->id)
            ->assertSee('100%');

        $this->assertTrue($milestone->fresh()->is_completed);
        $this->assertSame(100, $project->fresh()->progress);
    }

    public function test_adding_a_milestone_persists_it_and_recalculates_progress(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create(['progress' => 0]);
        Milestone::factory()->completado()->create(['project_id' => $project->id]);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->set('newMilestoneTitle', 'Nuevo hito del proyecto')
            ->call('agregarHito')
            ->assertSet('newMilestoneTitle', '')
            ->assertSee('Nuevo hito del proyecto');

        $this->assertDatabaseHas('milestones', [
            'project_id' => $project->id,
            'title' => 'Nuevo hito del proyecto',
            'is_completed' => false,
        ]);
        // 1 completado + 1 nuevo pendiente = 50%.
        $this->assertSame(50, $project->fresh()->progress);
    }

    public function test_adding_a_milestone_requires_a_title(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->set('newMilestoneTitle', '')
            ->call('agregarHito')
            ->assertHasErrors(['newMilestoneTitle']);
    }

    public function test_eliminar_hito_soft_deletes_it_and_recalculates_progress(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create(['progress' => 0]);
        $completado = Milestone::factory()->completado()->create(['project_id' => $project->id]);
        $pendiente = Milestone::factory()->create(['project_id' => $project->id]);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->call('confirmarEliminarHito', $pendiente->id)
            ->assertSet('confirmingMilestoneDeleteId', $pendiente->id)
            ->call('eliminarHito')
            ->assertSet('confirmingMilestoneDeleteId', null)
            ->assertSee('100%');

        $this->assertSoftDeleted('milestones', ['id' => $pendiente->id]);
        $this->assertSame(100, $project->fresh()->progress);
    }

    public function test_badge_shows_atrasado_when_project_status_is_atrasado(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->atrasado()->create();

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->assertSee('Atrasado');
    }

    public function test_badge_shows_a_tiempo_when_project_is_not_atrasado(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create([
            'due_date' => now()->addMonth(),
            'progress' => 20,
            'in_review' => false,
        ]);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->assertSee('A tiempo');
    }

    public function test_editar_opens_the_project_modal(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->call('editar')
            ->assertSet('showFormModal', true);
    }

    public function test_a_non_admin_not_assigned_to_the_project_gets_a_403(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->actingAs($user)
            ->get(route('proyectos.show', $project))
            ->assertForbidden();
    }

    public function test_an_assigned_non_admin_can_view_the_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['name' => 'Proyecto Asignado']);
        $project->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->assertSee('Proyecto Asignado');
    }
}
