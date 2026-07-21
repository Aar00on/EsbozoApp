<?php

namespace App\Livewire\Proyectos;

use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Ficha de proyecto (`/proyectos/{project}`, ruta `proyectos.show`):
 * información general (con ícono lápiz que abre `ProyectoModal` anidado en
 * modo edición) + checklist de hitos, todo reactivo sin recargar la página.
 *
 * Ver el comentario extenso sobre el footgun de Livewire full-page en
 * `resources/views/livewire/proyectos/ficha.blade.php` — el modal de editar
 * (que a su vez puede anidar el modal de Cliente) debe vivir dentro del único
 * `<div>` raíz de esta vista.
 */
#[Layout('layouts.app')]
class Ficha extends Component
{
    public Project $project;

    public bool $showFormModal = false;

    public int $formNonce = 0;

    public string $newMilestoneTitle = '';

    public ?int $confirmingMilestoneDeleteId = null;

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

    public function render()
    {
        /** @var Collection<int, Milestone> $milestones */
        $milestones = $this->project->milestones()->get();

        $half = (int) ceil($milestones->count() / 2);

        return view('livewire.proyectos.ficha', [
            'milestonesColumnaUno' => $milestones->take($half),
            'milestonesColumnaDos' => $milestones->slice($half),
        ]);
    }
}
