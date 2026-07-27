<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Proyectos\Ficha;
use App\Models\Label;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Etiquetas/notas/adjuntos/historial vivían en
     * App\Livewire\Tablero\TarjetaModal (detalle de tarjeta de proyecto en
     * el tablero) — se movieron aquí al separar Proyecto de Tarjeta (brief:
     * "se debe separar proyecto de tarjeta, no deben ser lo mismo").
     */
    public function test_guardar_notas_persists_and_logs_activity(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->set('cardNotes', 'Cliente pidió cambiar el logo a azul.')
            ->call('guardarNotas');

        $this->assertSame('Cliente pidió cambiar el logo a azul.', $project->fresh()->card_notes);
        $this->assertDatabaseHas('project_activity_logs', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_toggle_agregar_etiqueta_shows_and_hides_the_picker(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();
        Label::factory()->create(['name' => 'Urgente']);

        $component = Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->assertSet('mostrarAgregarEtiqueta', false)
            ->assertDontSee('+ Urgente');

        $component->call('toggleAgregarEtiqueta')
            ->assertSet('mostrarAgregarEtiqueta', true)
            ->assertSee('+ Urgente');
    }

    public function test_toggle_etiqueta_attaches_and_detaches(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $label = Label::factory()->create();

        $component = Livewire::actingAs($user)->test(Ficha::class, ['project' => $project]);

        $component->call('toggleEtiqueta', $label->id);
        $this->assertTrue($project->labels()->where('labels.id', $label->id)->exists());

        $component->call('toggleEtiqueta', $label->id);
        $this->assertFalse($project->labels()->where('labels.id', $label->id)->exists());
    }

    public function test_a_project_cannot_have_more_than_3_labels(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $labels = Label::factory()->count(4)->create();

        $component = Livewire::actingAs($user)->test(Ficha::class, ['project' => $project]);

        foreach ($labels as $label) {
            $component->call('toggleEtiqueta', $label->id);
        }

        $this->assertSame(3, $project->labels()->count());
    }

    public function test_crear_etiqueta_creates_and_attaches_it(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->set('nuevaEtiquetaNombre', 'Urgente')
            ->call('crearEtiqueta');

        $label = Label::where('name', 'Urgente')->firstOrFail();
        $this->assertTrue($project->labels()->where('labels.id', $label->id)->exists());
    }

    public function test_crear_etiqueta_can_use_a_free_hex_color(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->set('nuevaEtiquetaNombre', 'Prioridad')
            ->set('nuevaEtiquetaHex', '#ff5733')
            ->call('crearEtiqueta');

        $label = Label::where('name', 'Prioridad')->firstOrFail();
        $this->assertSame('#ff5733', $label->hex_color);
    }

    public function test_subir_archivo_stores_it_and_creates_an_attachment(): void
    {
        Storage::fake('local');

        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('documento.pdf', 100);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->set('nuevoArchivo', $file)
            ->call('subirArchivo');

        $attachment = ProjectAttachment::where('project_id', $project->id)->firstOrFail();
        $this->assertSame('documento.pdf', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_eliminar_archivo_removes_it_from_disk_and_db(): void
    {
        Storage::fake('local');

        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $path = 'project-attachments/'.$project->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = ProjectAttachment::factory()->create(['project_id' => $project->id, 'path' => $path]);

        Livewire::actingAs($user)
            ->test(Ficha::class, ['project' => $project])
            ->call('eliminarArchivo', $attachment->id);

        $this->assertDatabaseMissing('project_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }
}
