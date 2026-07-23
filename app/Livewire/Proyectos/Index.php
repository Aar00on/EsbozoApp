<?php

namespace App\Livewire\Proyectos;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de Proyectos: tabla paginada + filtros (servicio, estado,
 * cliente, rango de fecha de entrega) + buscador por nombre. Sigue el mismo
 * patrón de `App\Livewire\Clientes\Index` — ver
 * `resources/views/livewire/proyectos/index.blade.php` para el comentario
 * extenso sobre el footgun de Livewire full-page (slots reactivos / modales
 * anidados fuera del `wire:id`), que aquí tiene MÁS riesgo porque el modal de
 * Proyecto anida a su vez el modal de Cliente (3 niveles de componentes).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /**
     * El Dashboard (Fase 3) envía `?q=<término>` al buscador del header hacia
     * esta ruta — se hidrata automáticamente al montar gracias a #[Url].
     */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Valor crudo de la columna `service` (enum) o '' (todos los servicios).
     */
    #[Url(except: '')]
    public string $servicio = '';

    /**
     * Uno de los 5 valores humanizados de `Project::status` o '' (cualquier
     * estado). Se filtra en PHP sobre el accessor real (ver `render()`), no
     * reimplementando la lógica de fecha/precedencia en una query aparte.
     */
    #[Url(except: '')]
    public string $estado = '';

    #[Url(as: 'cliente', except: '')]
    public string $clienteId = '';

    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';

    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';

    public bool $showFormModal = false;

    public ?int $editingProjectId = null;

    /**
     * Ver docblock equivalente en `Clientes\Index::$formNonce`: fuerza un
     * `wire:key` fresco para `ProyectoModal` cada vez que se abre en modo
     * "crear", para no arrastrar el estado de un formulario anterior.
     */
    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingProjectId = null;

    public ?string $flashMessage = null;

    /**
     * Los 5 valores posibles de `Project::status`, en el orden que deben
     * aparecer en el dropdown de filtro de estado.
     *
     * @return array<int, string>
     */
    public function estadosDisponibles(): array
    {
        return ['Pendiente', 'En progreso', 'Revisión', 'Completado', 'Atrasado'];
    }

    /**
     * @return array<string, string>
     */
    public function serviciosDisponibles(): array
    {
        return Project::serviceLabels();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Client>
     */
    public function clientesDisponibles(): \Illuminate\Support\Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedServicio(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    public function updatedClienteId(): void
    {
        $this->resetPage();
    }

    public function updatedFechaDesde(): void
    {
        $this->resetPage();
    }

    public function updatedFechaHasta(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'servicio', 'estado', 'clienteId', 'fechaDesde', 'fechaHasta']);
        $this->resetPage();
    }

    public function crear(): void
    {
        $this->editingProjectId = null;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function editar(int $projectId): void
    {
        $this->editingProjectId = $projectId;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    #[On('proyecto-guardado')]
    public function onProyectoGuardado(int $projectId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingProjectId = null;
        $this->flashMessage = $wasCreated ? 'Proyecto creado correctamente.' : 'Proyecto actualizado correctamente.';
    }

    #[On('cerrar-modal-proyecto')]
    public function cerrarModalProyecto(): void
    {
        $this->showFormModal = false;
        $this->editingProjectId = null;
    }

    public function confirmarEliminar(int $projectId): void
    {
        $this->deletingProjectId = $projectId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingProjectId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Project`).
     */
    public function eliminar(): void
    {
        if ($this->deletingProjectId) {
            Project::find($this->deletingProjectId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingProjectId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
        $this->resetPage();
    }

    /**
     * Proyectos agrupados por estado (admin-only, brief: "reemplaza la
     * gráfica por 5 columnas o 5 tarjetas que muestren los proyectos
     * listados... en el ancho completo de la sección reemplazando proyectos
     * por estado"). A diferencia de `Project::estadisticasPorEstado()`
     * (solo conteos, para la dona de Chart.js que sigue usando
     * `Proyectos\TableroAdmin`), aquí se necesita el listado real de
     * proyectos por columna — independiente de los filtros de la tabla de
     * abajo, mismo criterio que ya tenía la gráfica que reemplaza.
     *
     * @return array<string, \Illuminate\Support\Collection<int, Project>>
     */
    private function proyectosAgrupadosPorEstado(): array
    {
        $estados = ['Atrasado', 'Revisión', 'Pendiente', 'En progreso', 'Completado'];

        $agrupados = Project::with('client')
            ->orderBy('due_date')
            ->get()
            ->groupBy(fn (Project $project): string => $project->status);

        return collect($estados)
            ->mapWithKeys(fn (string $estado) => [$estado => $agrupados->get($estado, collect())->values()])
            ->all();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Project>
     */
    private function baseQuery()
    {
        $query = Project::query()->with(['client', 'assignedUsers']);

        // Un empleado (role != admin) solo ve los proyectos donde aparece
        // como responsable asignado — el admin ve todos, sin restricción.
        // Ver `Project::assignedUsers()` / decisión de spec en la Fase 2.
        if (auth()->user()->role !== 'admin') {
            $query->whereHas('assignedUsers', function ($q) {
                $q->where('users.id', auth()->id());
            });
        }

        if ($this->servicio !== '') {
            $query->where('service', $this->servicio);
        }

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->fechaDesde !== '') {
            $query->whereDate('due_date', '>=', $this->fechaDesde);
        }

        if ($this->fechaHasta !== '') {
            $query->whereDate('due_date', '<=', $this->fechaHasta);
        }

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        return $query;
    }

    public function render()
    {
        // El filtro de estado se aplica en PHP sobre `Project::status`
        // (accessor con precedencia de 5 niveles, Fase 1) en vez de
        // reimplementar la comparación de fechas en SQL — así nunca puede
        // divergir del badge/estado que se muestra en la tabla. El resto de
        // los filtros (servicio, cliente, rango de fecha, buscador) sí van a
        // nivel de query porque mapean 1:1 a columnas reales.
        $projects = $this->baseQuery()->orderBy('due_date')->get();

        if ($this->estado !== '') {
            $projects = $projects->filter(fn (Project $project) => $project->status === $this->estado)->values();
        }

        $perPage = 10;
        $page = $this->getPage();

        $paginated = new LengthAwarePaginator(
            $projects->forPage($page, $perPage)->values(),
            $projects->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page'],
        );

        return view('livewire.proyectos.index', [
            'projects' => $paginated,
            'proyectosAgrupadosPorEstado' => $this->proyectosAgrupadosPorEstado(),
        ]);
    }
}
