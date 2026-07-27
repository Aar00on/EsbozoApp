<?php

namespace App\Livewire\Tablero;

use App\Models\Label;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectAttachment;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Modal de detalle de tarjeta (hijo de `App\Livewire\Tablero\Index` o del
 * tablero macro del admin) — brief: "agregar detalle en las tarjetas, notas
 * en la misma y agregar un historial de modificaciones, se deben añadir los
 * hitos a las tarjetas, también poderse adjuntar archivos de distintos
 * formatos, agregar opción de crear etiquetas máximo 3".
 *
 * Mismo footgun de nesting que el resto del tablero: el bloque que abre este
 * componente debe vivir DENTRO del `<div>` raíz del padre.
 */
class TarjetaModal extends Component
{
    use WithFileUploads;

    public int $projectId;

    public string $cardNotes = '';

    public string $newMilestoneTitle = '';

    #[Validate('nullable|file|max:10240')] // 10MB
    public $nuevoArchivo = null;

    public string $nuevaEtiquetaNombre = '';

    public string $nuevaEtiquetaColor = '';

    /**
     * Color libre opcional (brief: "más variado elegir el color... paleta
     * rgb") — vacío usa `nuevaEtiquetaColor` (paleta curada); si se llena
     * (vía `<input type="color">`), manda sobre la paleta.
     */
    public string $nuevaEtiquetaHex = '';

    public bool $mostrarAgregarEtiqueta = false;

    public ?string $flashMessage = null;

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;

        $project = Project::findOrFail($projectId);
        $this->cardNotes = (string) $project->card_notes;
        $this->nuevaEtiquetaColor = array_key_first(Label::colorOptions());
    }

    public function project(): Project
    {
        return Project::with(['client', 'milestones', 'labels', 'attachments', 'activityLogs.user'])->findOrFail($this->projectId);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Label>
     */
    public function etiquetasDisponibles(): \Illuminate\Support\Collection
    {
        return Label::orderBy('name')->get();
    }

    public function guardarNotas(): void
    {
        $this->validate(['cardNotes' => ['nullable', 'string', 'max:5000']]);

        $project = Project::findOrFail($this->projectId);
        $project->update(['card_notes' => $this->cardNotes !== '' ? $this->cardNotes : null]);
        $project->registrarActividad('Actualizó las notas de la tarjeta.');

        $this->flashMessage = 'Notas guardadas.';
    }

    public function agregarHito(): void
    {
        $this->validate([
            'newMilestoneTitle' => ['required', 'string', 'max:255'],
        ], [
            'newMilestoneTitle.required' => 'Escribe el nombre del hito.',
        ]);

        $project = Project::findOrFail($this->projectId);
        $nextPosition = ((int) $project->milestones()->max('position')) + 1;

        Milestone::create([
            'project_id' => $project->id,
            'title' => $this->newMilestoneTitle,
            'is_completed' => false,
            'position' => $nextPosition,
        ]);

        $project->registrarActividad("Agregó el hito \"{$this->newMilestoneTitle}\".");
        $this->newMilestoneTitle = '';
    }

    /**
     * Mismo patrón que `App\Livewire\Proyectos\Ficha::toggleMilestone()`:
     * `MilestoneObserver` ya recalcula `Project::progress` al guardar.
     */
    public function toggleMilestone(int $milestoneId): void
    {
        $project = Project::findOrFail($this->projectId);
        $milestone = $project->milestones()->find($milestoneId);

        if ($milestone) {
            $milestone->update(['is_completed' => ! $milestone->is_completed]);
            $project->registrarActividad(($milestone->is_completed ? 'Completó' : 'Reabrió')." el hito \"{$milestone->title}\".");
        }
    }

    /**
     * Elimina un hito — solo admin (brief: "solo el administrador, el
     * usuario normal no puede visualizar esta opción de eliminar los
     * hitos"). El botón ya está oculto para no-admins en la vista, pero se
     * re-valida el rol aquí porque `wire:click` es una llamada de método
     * pública: cualquiera podría invocarla directo sin pasar por la vista.
     * `MilestoneObserver::deleted()` ya recalcula `Project::progress`.
     */
    public function eliminarHito(int $milestoneId): void
    {
        if (auth()->user()->role !== 'admin') {
            return;
        }

        $project = Project::findOrFail($this->projectId);
        $milestone = $project->milestones()->find($milestoneId);

        if ($milestone) {
            $milestone->delete();
            $project->registrarActividad("Eliminó el hito \"{$milestone->title}\".");
        }
    }

    /**
     * Muestra/oculta el selector de etiquetas (opciones existentes + form de
     * crear una nueva) — brief: "que se acceda a través de un botón que diga
     * agregar etiquetas y que ahí sí despliegue el campo de etiqueta".
     */
    public function toggleAgregarEtiqueta(): void
    {
        $this->mostrarAgregarEtiqueta = ! $this->mostrarAgregarEtiqueta;
    }

    /**
     * Etiquetas existentes: máximo 3 por tarjeta (brief). No se valida aparte
     * con `rules()` porque es un simple toggle, no un formulario tradicional.
     */
    public function toggleEtiqueta(int $labelId): void
    {
        $project = Project::findOrFail($this->projectId);
        $label = Label::findOrFail($labelId);

        if ($project->labels()->where('labels.id', $labelId)->exists()) {
            $project->labels()->detach($labelId);
            $project->registrarActividad("Quitó la etiqueta \"{$label->name}\".");

            return;
        }

        if ($project->labels()->count() >= 3) {
            $this->flashMessage = 'Una tarjeta admite máximo 3 etiquetas.';

            return;
        }

        $project->labels()->attach($labelId);
        $project->registrarActividad("Agregó la etiqueta \"{$label->name}\".");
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

        $project = Project::findOrFail($this->projectId);

        if ($project->labels()->count() >= 3) {
            $this->flashMessage = 'Una tarjeta admite máximo 3 etiquetas.';

            return;
        }

        $label = Label::create([
            'name' => $this->nuevaEtiquetaNombre,
            'color_classes' => $this->nuevaEtiquetaColor,
            'hex_color' => $this->nuevaEtiquetaHex !== '' ? $this->nuevaEtiquetaHex : null,
        ]);

        $project->labels()->attach($label->id);
        $project->registrarActividad("Creó y agregó la etiqueta \"{$label->name}\".");

        $this->nuevaEtiquetaNombre = '';
        $this->nuevaEtiquetaHex = '';
    }

    public function subirArchivo(): void
    {
        $this->validate();

        if (! $this->nuevoArchivo) {
            return;
        }

        $project = Project::findOrFail($this->projectId);
        $path = $this->nuevoArchivo->store("project-attachments/{$project->id}", 'local');

        ProjectAttachment::create([
            'project_id' => $project->id,
            'user_id' => auth()->id(),
            'original_name' => $this->nuevoArchivo->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $this->nuevoArchivo->getMimeType(),
            'size' => $this->nuevoArchivo->getSize(),
        ]);

        $project->registrarActividad("Adjuntó el archivo \"{$this->nuevoArchivo->getClientOriginalName()}\".");
        $this->nuevoArchivo = null;
        $this->flashMessage = 'Archivo adjuntado correctamente.';
    }

    public function eliminarArchivo(int $attachmentId): void
    {
        $attachment = ProjectAttachment::where('project_id', $this->projectId)->find($attachmentId);

        if (! $attachment) {
            return;
        }

        Storage::disk('local')->delete($attachment->path);
        $nombre = $attachment->original_name;
        $attachment->delete();

        Project::findOrFail($this->projectId)->registrarActividad("Eliminó el archivo \"{$nombre}\".");
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-tarjeta');
    }

    public function render()
    {
        return view('livewire.tablero.tarjeta-modal', [
            'project' => $this->project(),
            'etiquetas' => $this->etiquetasDisponibles(),
        ]);
    }
}
