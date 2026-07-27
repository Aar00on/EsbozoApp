<?php

namespace App\Livewire\Proyectos;

use App\Models\Label;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectAttachment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Ficha de proyecto (`/proyectos/{project}`, ruta `proyectos.show`):
 * información general (con ícono lápiz que abre `ProyectoModal` anidado en
 * modo edición) + checklist de hitos + etiquetas/notas/adjuntos/historial,
 * todo reactivo sin recargar la página.
 *
 * Etiquetas/notas/adjuntos/historial vivían antes en
 * `App\Livewire\Tablero\TarjetaModal` (el detalle de una tarjeta de
 * proyecto en el tablero) — se movieron aquí al separar Proyecto de Tarjeta
 * (brief: "se debe separar proyecto de tarjeta, no deben ser lo mismo, ya
 * que las tarjetas son tareas asignadas que se deben crear desde mi
 * tablero"): un proyecto ya no aparece como tarjeta en ningún tablero, así
 * que esta es ahora la única superficie donde se gestionan.
 *
 * Ver el comentario extenso sobre el footgun de Livewire full-page en
 * `resources/views/livewire/proyectos/ficha.blade.php` — el modal de editar
 * (que a su vez puede anidar el modal de Cliente) debe vivir dentro del único
 * `<div>` raíz de esta vista.
 */
#[Layout('layouts.app')]
class Ficha extends Component
{
    use WithFileUploads;

    public Project $project;

    public bool $showFormModal = false;

    public int $formNonce = 0;

    public string $newMilestoneTitle = '';

    public ?int $confirmingMilestoneDeleteId = null;

    public string $cardNotes = '';

    public string $nuevaEtiquetaNombre = '';

    public string $nuevaEtiquetaColor = '';

    public string $nuevaEtiquetaHex = '';

    public bool $mostrarAgregarEtiqueta = false;

    #[Validate('nullable|file|max:10240')] // 10MB
    public $nuevoArchivo = null;

    public ?string $flashMessage = null;

    public function mount(Project $project): void
    {
        // Mismo criterio de visibilidad que Proyectos\Index::baseQuery(): un
        // empleado no-admin solo puede abrir la ficha de un proyecto donde
        // aparece como responsable asignado (evita el acceso directo por URL
        // a proyectos ajenos que el listado ya le oculta).
        if (auth()->user()->role !== 'admin' && ! $project->assignedUsers()->where('users.id', auth()->id())->exists()) {
            abort(403, 'No tienes permiso para ver este proyecto.');
        }

        $this->project = $project;
        $this->cardNotes = (string) $project->card_notes;
        $this->nuevaEtiquetaColor = array_key_first(Label::colorOptions());
    }

    public function editar(): void
    {
        $this->formNonce++;
        $this->showFormModal = true;
    }

    #[On('proyecto-guardado')]
    public function onProyectoGuardado(int $projectId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->project->refresh();
        $this->flashMessage = 'Proyecto actualizado correctamente.';
    }

    #[On('cerrar-modal-proyecto')]
    public function cerrarModalProyecto(): void
    {
        $this->showFormModal = false;
    }

    /**
     * Marca/desmarca un hito. El recálculo de `Project::progress` ya está
     * cableado vía `MilestoneObserver` (Fase 1) al guardar el modelo — aquí
     * solo se refresca `$this->project` para reflejarlo de inmediato en la
     * vista sin recargar la página.
     */
    public function toggleMilestone(int $milestoneId): void
    {
        $milestone = $this->project->milestones()->find($milestoneId);

        if ($milestone) {
            $milestone->update(['is_completed' => ! $milestone->is_completed]);
            $this->project->refresh();
        }
    }

    public function agregarHito(): void
    {
        $this->validate([
            'newMilestoneTitle' => ['required', 'string', 'max:255'],
        ], [
            'newMilestoneTitle.required' => 'Escribe el nombre del nuevo hito.',
        ]);

        $nextPosition = ((int) $this->project->milestones()->max('position')) + 1;

        Milestone::create([
            'project_id' => $this->project->id,
            'title' => $this->newMilestoneTitle,
            'is_completed' => false,
            'position' => $nextPosition,
        ]);

        $this->newMilestoneTitle = '';
        $this->project->refresh();
    }

    public function confirmarEliminarHito(int $milestoneId): void
    {
        $this->confirmingMilestoneDeleteId = $milestoneId;
    }

    public function cancelarEliminarHito(): void
    {
        $this->confirmingMilestoneDeleteId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Milestone`).
     */
    public function eliminarHito(): void
    {
        if ($this->confirmingMilestoneDeleteId) {
            $this->project->milestones()->find($this->confirmingMilestoneDeleteId)?->delete();
            $this->project->refresh();
        }

        $this->confirmingMilestoneDeleteId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
    }

    public function guardarNotas(): void
    {
        $this->validate(['cardNotes' => ['nullable', 'string', 'max:5000']]);

        $this->project->update(['card_notes' => $this->cardNotes !== '' ? $this->cardNotes : null]);
        $this->project->registrarActividad('Actualizó las notas del proyecto.');

        $this->flashMessage = 'Notas guardadas.';
    }

    /**
     * @return Collection<int, Label>
     */
    public function etiquetasDisponibles(): Collection
    {
        return Label::orderBy('name')->get();
    }

    public function toggleAgregarEtiqueta(): void
    {
        $this->mostrarAgregarEtiqueta = ! $this->mostrarAgregarEtiqueta;
    }

    /**
     * Etiquetas existentes: máximo 3 por proyecto (mismo límite que tenía
     * `TarjetaModal`).
     */
    public function toggleEtiqueta(int $labelId): void
    {
        $label = Label::findOrFail($labelId);

        if ($this->project->labels()->where('labels.id', $labelId)->exists()) {
            $this->project->labels()->detach($labelId);
            $this->project->registrarActividad("Quitó la etiqueta \"{$label->name}\".");

            return;
        }

        if ($this->project->labels()->count() >= 3) {
            $this->flashMessage = 'Un proyecto admite máximo 3 etiquetas.';

            return;
        }

        $this->project->labels()->attach($labelId);
        $this->project->registrarActividad("Agregó la etiqueta \"{$label->name}\".");
    }

    public function crearEtiqueta(): void
    {
        $this->validate([
            'nuevaEtiquetaNombre' => ['required', 'string', 'max:50'],
            'nuevaEtiquetaHex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'nuevaEtiquetaNombre.required' => 'Escribe el nombre de la etiqueta.',
            'nuevaEtiquetaHex.regex' => 'El color libre debe ser un hex válido.',
        ]);

        if ($this->project->labels()->count() >= 3) {
            $this->flashMessage = 'Un proyecto admite máximo 3 etiquetas.';

            return;
        }

        $label = Label::create([
            'name' => $this->nuevaEtiquetaNombre,
            'color_classes' => $this->nuevaEtiquetaColor,
            'hex_color' => $this->nuevaEtiquetaHex !== '' ? $this->nuevaEtiquetaHex : null,
        ]);

        $this->project->labels()->attach($label->id);
        $this->project->registrarActividad("Creó y agregó la etiqueta \"{$label->name}\".");

        $this->nuevaEtiquetaNombre = '';
        $this->nuevaEtiquetaHex = '';
    }

    public function subirArchivo(): void
    {
        $this->validate();

        if (! $this->nuevoArchivo) {
            return;
        }

        $path = $this->nuevoArchivo->store("project-attachments/{$this->project->id}", 'local');

        ProjectAttachment::create([
            'project_id' => $this->project->id,
            'user_id' => auth()->id(),
            'original_name' => $this->nuevoArchivo->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $this->nuevoArchivo->getMimeType(),
            'size' => $this->nuevoArchivo->getSize(),
        ]);

        $this->project->registrarActividad("Adjuntó el archivo \"{$this->nuevoArchivo->getClientOriginalName()}\".");
        $this->nuevoArchivo = null;
        $this->flashMessage = 'Archivo adjuntado correctamente.';
    }

    public function eliminarArchivo(int $attachmentId): void
    {
        $attachment = ProjectAttachment::where('project_id', $this->project->id)->find($attachmentId);

        if (! $attachment) {
            return;
        }

        Storage::disk('local')->delete($attachment->path);
        $nombre = $attachment->original_name;
        $attachment->delete();

        $this->project->registrarActividad("Eliminó el archivo \"{$nombre}\".");
    }

    public function render()
    {
        /** @var Collection<int, Milestone> $milestones */
        $milestones = $this->project->milestones()->get();

        $half = (int) ceil($milestones->count() / 2);

        $this->project->load(['labels', 'attachments', 'activityLogs.user']);

        return view('livewire.proyectos.ficha', [
            'milestonesColumnaUno' => $milestones->take($half),
            'milestonesColumnaDos' => $milestones->slice($half),
            'etiquetas' => $this->etiquetasDisponibles(),
        ]);
    }
}
