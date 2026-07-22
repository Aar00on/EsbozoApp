<?php

namespace App\Livewire\Proyectos;

use App\Models\Alert;
use App\Models\Board;
use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Proyectos\Index` o
 * `App\Livewire\Proyectos\Ficha`) para crear/editar un proyecto.
 *
 * ⚠️ Footgun CRÍTICO del brief Fase 4b: el botón "Crear Nuevo Cliente" abre
 * `App\Livewire\Clientes\ClienteModal` ANIDADO dentro de este mismo
 * componente (ver `$showClienteModal` / `$clienteModalNonce` abajo y el
 * comentario extenso en
 * `resources/views/livewire/proyectos/proyecto-modal.blade.php`). El bloque
 * `@if ($showClienteModal) <livewire:clientes.cliente-modal ... />` DEBE
 * vivir dentro del único `<div>` raíz que esta vista retorna (el propio
 * overlay del modal de Proyecto) — si se coloca como hermano después de su
 * `</div>` de cierre, el morph nunca lo aplica al DOM vivo aunque
 * `Livewire::test(...)->html()` lo incluya (footgun heredado de Fase 4a,
 * invisible a Pest).
 *
 * Al guardar el cliente nuevo (evento `cliente-guardado` recibido aquí, NO en
 * el componente padre), este modal solo actualiza `$clientId` y cierra el
 * modal de cliente — el resto de los campos ya llenados (nombre, costo,
 * fechas, descripción) permanecen intactos porque es la MISMA instancia PHP
 * del componente, no un remount.
 */
class ProyectoModal extends Component
{
    public ?int $projectId = null;

    public string $name = '';

    public ?int $clientId = null;

    public ?int $boardId = null;

    public string $estimatedCost = '';

    public string $service = '';

    public string $orderDate = '';

    public string $dueDate = '';

    public string $description = '';

    /**
     * IDs de los empleados/usuarios responsables asignados (varios por
     * proyecto — ver `Project::assignedUsers()`).
     *
     * @var array<int, int>
     */
    public array $assignedUserIds = [];

    /**
     * Hitos a crear junto con el proyecto (solo aplica al CREAR — al editar,
     * el checklist de hitos ya existente se administra en
     * `App\Livewire\Proyectos\Ficha`, no aquí, para no duplicar esa lógica).
     * Cada fila es solo un título; posición y `is_completed=false` los pone
     * `guardar()`.
     *
     * @var array<int, array{title: string}>
     */
    public array $milestones = [];

    public string $nuevoServicioNombre = '';

    public bool $mostrarFormNuevoServicio = false;

    public bool $mostrarRenombrarServicios = false;

    public bool $showClienteModal = false;

    /**
     * Se incrementa cada vez que se abre el modal de cliente anidado para
     * forzar un `wire:key` fresco (mismo patrón que `Clientes\Index::$formNonce`).
     */
    public int $clienteModalNonce = 0;

    public function mount(?int $projectId = null, ?int $preasignarUsuarioId = null): void
    {
        $this->projectId = $projectId;

        if ($projectId === null) {
            $this->milestones = [$this->hitoVacio()];
            // "General" es el tablero por defecto para proyectos nuevos —
            // mismo criterio que la migración de backfill (ver
            // 2026_07_22_000004_add_board_id_and_notes_to_projects_table).
            $this->boardId = Board::firstOrCreate(['name' => 'General'])->id;

            // Al crear una tarjeta nueva directamente desde "Mi tablero"
            // (App\Livewire\Tablero\Index), el dueño de ese tablero debe
            // quedar asignado de una vez — si no, la tarjeta recién creada
            // no aparecería en el tablero desde el que se creó.
            if ($preasignarUsuarioId !== null) {
                $this->assignedUserIds = [$preasignarUsuarioId];
            }

            return;
        }

        $project = Project::findOrFail($projectId);

        $this->name = $project->name;
        $this->clientId = $project->client_id;
        $this->boardId = $project->board_id;
        $this->estimatedCost = (string) $project->estimated_cost;
        $this->service = $project->service;
        $this->orderDate = $project->order_date->format('Y-m-d');
        $this->dueDate = $project->due_date->format('Y-m-d');
        $this->description = (string) $project->description;
        $this->assignedUserIds = $project->assignedUsers()->pluck('users.id')->all();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Board>
     */
    public function tablerosDisponibles(): \Illuminate\Support\Collection
    {
        return Board::orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array{title: string}
     */
    private function hitoVacio(): array
    {
        return ['title' => ''];
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function usuariosAsignables(): \Illuminate\Support\Collection
    {
        return User::where('status', 'activo')->orderBy('name')->get(['id', 'name', 'role']);
    }

    public function agregarHitoRow(): void
    {
        $this->milestones[] = $this->hitoVacio();
    }

    public function quitarHitoRow(int $index): void
    {
        if (count($this->milestones) <= 1) {
            return;
        }

        unset($this->milestones[$index]);
        $this->milestones = array_values($this->milestones);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Client>
     */
    public function clientesDisponibles(): \Illuminate\Support\Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array<string, string>
     */
    public function serviciosDisponibles(): array
    {
        return Project::serviceLabels();
    }

    /**
     * Catálogo de servicios como modelos (para el bloque de renombrar) — a
     * diferencia de `serviciosDisponibles()`, que solo entrega slug => name
     * para el <select>.
     *
     * @return Collection<int, Service>
     */
    public function serviciosModelos(): Collection
    {
        return Service::orderBy('name')->get();
    }

    public function mostrarNuevoServicio(): void
    {
        $this->mostrarFormNuevoServicio = true;
    }

    /**
     * Crea un servicio nuevo desde este mismo form (brief: "incluye la
     * opción de añadir servicio dentro del forms de proyecto") y lo deja
     * seleccionado de inmediato en el <select> de Servicio.
     */
    public function crearServicio(): void
    {
        $this->validate([
            'nuevoServicioNombre' => ['required', 'string', 'max:255'],
        ], [
            'nuevoServicioNombre.required' => 'Escribe el nombre del nuevo servicio.',
        ]);

        $servicio = Service::crearDesdeNombre($this->nuevoServicioNombre);

        $this->service = $servicio->slug;
        $this->nuevoServicioNombre = '';
        $this->mostrarFormNuevoServicio = false;
    }

    public function toggleRenombrarServicios(): void
    {
        $this->mostrarRenombrarServicios = ! $this->mostrarRenombrarServicios;
    }

    /**
     * El `slug` nunca se toca desde aquí: es el valor que ya vive guardado
     * en `projects.service`, así que cambiarlo rompería el match con
     * proyectos existentes (mismo criterio que el catálogo original).
     */
    public function renombrarServicio(int $serviceId, string $nuevoNombre): void
    {
        $nuevoNombre = trim($nuevoNombre);

        if ($nuevoNombre === '') {
            return;
        }

        Service::whereKey($serviceId)->update(['name' => $nuevoNombre]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'clientId' => ['required', Rule::exists('clients', 'id')],
            'boardId' => ['required', Rule::exists('boards', 'id')],
            'estimatedCost' => ['required', 'numeric', 'min:0'],
            'service' => ['required', Rule::in(array_keys(Project::serviceLabels()))],
            'orderDate' => ['required', 'date'],
            'dueDate' => ['required', 'date', 'after_or_equal:orderDate'],
            'description' => ['required', 'string'],
            'assignedUserIds' => ['array'],
            'assignedUserIds.*' => [Rule::exists('users', 'id')],
            'milestones' => ['array'],
            'milestones.*.title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'clientId.required' => 'Selecciona un cliente.',
            'clientId.exists' => 'El cliente seleccionado no es válido.',
            'estimatedCost.required' => 'El costo estimado es obligatorio.',
            'estimatedCost.numeric' => 'El costo estimado debe ser un número.',
            'estimatedCost.min' => 'El costo estimado no puede ser negativo.',
            'service.required' => 'Selecciona el tipo de servicio.',
            'orderDate.required' => 'La fecha de pedido es obligatoria.',
            'orderDate.date' => 'Ingresa una fecha de pedido válida.',
            'dueDate.required' => 'La fecha de entrega es obligatoria.',
            'dueDate.date' => 'Ingresa una fecha de entrega válida.',
            'dueDate.after_or_equal' => 'La fecha de entrega no puede ser anterior a la fecha de pedido.',
            'description.required' => 'La descripción del proyecto es obligatoria.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre del proyecto',
            'clientId' => 'cliente',
            'boardId' => 'tablero',
            'estimatedCost' => 'costo estimado',
            'service' => 'servicio',
            'orderDate' => 'fecha de pedido',
            'dueDate' => 'fecha de entrega',
            'description' => 'descripción',
        ];
    }

    public function crearNuevoCliente(): void
    {
        $this->clienteModalNonce++;
        $this->showClienteModal = true;
    }

    #[On('cliente-guardado')]
    public function onClienteGuardado(int $clientId, bool $wasCreated): void
    {
        $this->clientId = $clientId;
        $this->showClienteModal = false;
    }

    #[On('cerrar-modal-cliente')]
    public function cerrarClienteModal(): void
    {
        $this->showClienteModal = false;
    }

    public function guardar(): void
    {
        $this->validate();

        $wasCreated = $this->projectId === null;
        $project = $wasCreated ? new Project() : Project::findOrFail($this->projectId);

        $project->fill([
            'name' => $this->name,
            'client_id' => $this->clientId,
            'board_id' => $this->boardId,
            'estimated_cost' => $this->estimatedCost,
            'service' => $this->service,
            'order_date' => $this->orderDate,
            'due_date' => $this->dueDate,
            'description' => $this->description,
        ]);

        $project->save();

        // sync() devuelve los ids realmente agregados ('attached') — solo a
        // esos se les notifica, no a los que ya estaban asignados desde antes.
        $sync = $project->assignedUsers()->sync($this->assignedUserIds);

        foreach ($sync['attached'] as $userId) {
            Alert::create([
                'user_id' => $userId,
                'title' => 'Proyecto asignado',
                'body' => "Se te asignó el proyecto \"{$project->name}\".",
                'type' => 'nueva_solicitud',
                'related_type' => Project::class,
                'related_id' => $project->id,
            ]);
        }

        if ($wasCreated) {
            $nextPosition = 1;

            foreach ($this->milestones as $milestone) {
                $title = trim($milestone['title'] ?? '');

                if ($title === '') {
                    continue;
                }

                Milestone::create([
                    'project_id' => $project->id,
                    'title' => $title,
                    'is_completed' => false,
                    'position' => $nextPosition++,
                ]);
            }

            if ($nextPosition > 1) {
                $project->recalculateProgress();
            }
        }

        $this->dispatch('proyecto-guardado', projectId: $project->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-proyecto');
    }

    public function render()
    {
        return view('livewire.proyectos.proyecto-modal', [
            'clientes' => $this->clientesDisponibles(),
            'servicios' => $this->serviciosDisponibles(),
            'serviciosModelos' => $this->serviciosModelos(),
            'usuarios' => $this->usuariosAsignables(),
            'tableros' => $this->tablerosDisponibles(),
        ]);
    }
}
