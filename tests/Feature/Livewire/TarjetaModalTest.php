<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\TarjetaModal;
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

class TarjetaModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guardar_notas_persists_and_logs_activity(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->set('cardNotes', 'Cliente pidió cambiar el logo a azul.')
            ->call('guardarNotas');

        $this->assertSame('Cliente pidió cambiar el logo a azul.', $project->fresh()->card_notes);
        $this->assertDatabaseHas('project_activity_logs', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_agregar_hito_creates_a_milestone(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->set('newMilestoneTitle', 'Boceto inicial')
            ->call('agregarHito');

        $this->assertDatabaseHas('milestones', [
            'project_id' => $project->id,
            'title' => 'Boceto inicial',
        ]);
    }

    public function test_toggle_milestone_marks_it_completed(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $milestone = Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->call('toggleMilestone', $milestone->id);

        $this->assertTrue($milestone->fresh()->is_completed);
    }

    public function test_eliminar_hito_removes_it_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $milestone = Milestone::factory()->create(['project_id' => $project->id]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->call('eliminarHito', $milestone->id);

        $this->assertSoftDeleted('milestones', ['id' => $milestone->id]);
    }

    public function test_eliminar_hito_does_nothing_for_a_non_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create();
        $milestone = Milestone::factory()->create(['project_id' => $project->id]);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->call('eliminarHito', $milestone->id);

        $this->assertDatabaseHas('milestones', ['id' => $milestone->id, 'deleted_at' => null]);
    }

    public function test_only_an_admin_sees_the_delete_milestone_button(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create();
        Milestone::factory()->create(['project_id' => $project->id, 'title' => 'Boceto inicial']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->assertSeeHtml('Eliminar hito');

        Livewire::actingAs($empleado)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->assertDontSeeHtml('Eliminar hito');
    }

    /**
     * Brief: el selector de etiquetas (opciones existentes + crear nueva)
     * debe estar oculto por defecto y solo desplegarse al hacer clic en el
     * botón "Agregar etiquetas".
     */
    public function test_toggle_agregar_etiqueta_shows_and_hides_the_picker(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        Label::factory()->create(['name' => 'Urgente']);

        $component = Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->assertSet('mostrarAgregarEtiqueta', false)
            ->assertDontSee('+ Urgente');

        $component->call('toggleAgregarEtiqueta')
            ->assertSet('mostrarAgregarEtiqueta', true)
            ->assertSee('+ Urgente');

        $component->call('toggleAgregarEtiqueta')
            ->assertSet('mostrarAgregarEtiqueta', false)
            ->assertDontSee('+ Urgente');
    }

    public function test_toggle_etiqueta_attaches_and_detaches(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $label = Label::factory()->create();

        $component = Livewire::actingAs($user)->test(TarjetaModal::class, ['projectId' => $project->id]);

        $component->call('toggleEtiqueta', $label->id);
        $this->assertTrue($project->labels()->where('labels.id', $label->id)->exists());

        $component->call('toggleEtiqueta', $label->id);
        $this->assertFalse($project->labels()->where('labels.id', $label->id)->exists());
    }

    public function test_a_card_cannot_have_more_than_3_labels(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $labels = Label::factory()->count(4)->create();

        $component = Livewire::actingAs($user)->test(TarjetaModal::class, ['projectId' => $project->id]);

        foreach ($labels as $label) {
            $component->call('toggleEtiqueta', $label->id);
        }

        $this->assertSame(3, $project->labels()->count());
    }

    public function test_crear_etiqueta_creates_and_attaches_it(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->set('nuevaEtiquetaNombre', 'Urgente')
            ->call('crearEtiqueta');

        $label = Label::where('name', 'Urgente')->firstOrFail();
        $this->assertTrue($project->labels()->where('labels.id', $label->id)->exists());
    }

    public function test_crear_etiqueta_can_use_a_free_hex_color(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->set('nuevaEtiquetaNombre', 'Prioridad')
            ->set('nuevaEtiquetaHex', '#ff5733')
            ->call('crearEtiqueta');

        $label = Label::where('name', 'Prioridad')->firstOrFail();
        $this->assertSame('#ff5733', $label->hex_color);
        $this->assertSame('', $label->chipClasses());
        $this->assertStringContainsString('#ff5733', $label->chipStyle());
    }

    public function test_crear_etiqueta_rejects_an_invalid_hex_color(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->set('nuevaEtiquetaNombre', 'Prioridad')
            ->set('nuevaEtiquetaHex', 'no-es-un-hex')
            ->call('crearEtiqueta')
            ->assertHasErrors(['nuevaEtiquetaHex' => 'regex']);
    }

    public function test_subir_archivo_stores_it_and_creates_an_attachment(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('documento.pdf', 100);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->set('nuevoArchivo', $file)
            ->call('subirArchivo');

        $attachment = ProjectAttachment::where('project_id', $project->id)->firstOrFail();
        $this->assertSame('documento.pdf', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_eliminar_archivo_removes_it_from_disk_and_db(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $project = Project::factory()->create();
        $path = 'project-attachments/'.$project->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = ProjectAttachment::factory()->create(['project_id' => $project->id, 'path' => $path]);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->call('eliminarArchivo', $attachment->id);

        $this->assertDatabaseMissing('project_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['projectId' => $project->id])
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-tarjeta');
    }
}
