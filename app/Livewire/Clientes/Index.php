<?php

namespace App\Livewire\Clientes;

use App\Models\Client;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de Clientes: tabla paginada + chips de filtro
 * (Todos/Activo/Con Deuda/Inactivo) + buscador por nombre. Ver
 * `resources/views/livewire/clientes/index.blade.php` — declara sus
 * <x-slot> a nivel raíz, no envolver en <x-app-layout> (ver footgun de
 * Fase 3 en .superpowers/sdd/progress.md).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /**
     * Valores posibles: 'todos' (default), 'activo', 'con_deuda', 'inactivo'
     * (los 4 chips visibles de la spec) además de 'vip' y 'nuevos' —
     * pseudo-filtros sin chip propio en esta pantalla que llegan
     * exclusivamente por el query param `?filtro=` que ya envían los chips
     * "VIP"/"Nuevos" del dashboard (ver brief Fase 3 punto 4 / Fase 4 punto
     * 2). El atributo #[Url] hidrata esta propiedad automáticamente desde
     * la query string al montar el componente, así que las rutas del
     * dashboard funcionan sin lógica adicional en mount().
     */
    #[Url(as: 'filtro', except: 'todos')]
    public string $filtro = 'todos';

    public string $search = '';

    public bool $showFormModal = false;

    public ?int $editingClientId = null;

    /**
     * Se incrementa cada vez que se abre el modal en modo "crear" para
     * forzar un `wire:key` distinto y garantizar que ClienteModal se monte
     * limpio (sin arrastrar el estado de un formulario anterior) aunque el
     * usuario abra "Añadir cliente" varias veces seguidas.
     */
    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingClientId = null;

    public ?string $flashMessage = null;

    /**
     * Chips de filtro visibles en la UI (las 4 de la spec). 'vip'/'nuevos'
     * no tienen chip propio — ver docblock de `$filtro`.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function chips(): array
    {
        return [
            ['value' => 'todos', 'label' => 'Todos'],
            ['value' => 'activo', 'label' => 'Activo'],
            ['value' => 'con_deuda', 'label' => 'Con deuda'],
            ['value' => 'inactivo', 'label' => 'Inactivo'],
            ['value' => 'recurrente', 'label' => 'Recurrentes'],
        ];
    }

    /**
     * Total de clientes para cada chip (brief: "que aparezca un total de
     * clientes activos, si hay clientes con deuda o inactivos, igualmente
     * debe aparecer el total") — independiente de `$search`/`$filtro`
     * actuales, para que el número no cambie según qué chip esté
     * seleccionado.
     *
     * @return array<string, int>
     */
    public function conteos(): array
    {
        return [
            'todos' => Client::count(),
            'activo' => Client::where('status', 'activo')->count(),
            'con_deuda' => Client::where('status', 'con_deuda')->count(),
            'inactivo' => Client::where('status', 'inactivo')->count(),
            'recurrente' => Client::where('is_recurrente', true)->count(),
        ];
    }

    public function updatedFiltro(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function crear(): void
    {
        $this->editingClientId = null;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function editar(int $clientId): void
    {
        $this->editingClientId = $clientId;
        $this->showFormModal = true;
    }

    #[On('cliente-guardado')]
    public function onClienteGuardado(int $clientId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingClientId = null;
        $this->flashMessage = $wasCreated ? 'Cliente creado correctamente.' : 'Cliente actualizado correctamente.';
    }

    #[On('cerrar-modal-cliente')]
    public function cerrarModalCliente(): void
    {
        $this->showFormModal = false;
        $this->editingClientId = null;
    }

    public function confirmarEliminar(int $clientId): void
    {
        $this->deletingClientId = $clientId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingClientId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Client`): el registro
     * deja de aparecer en el listado normal pero permanece en la tabla
     * `clients` (columna `deleted_at`), no un hard delete.
     */
    public function eliminar(): void
    {
        if ($this->deletingClientId) {
            Client::find($this->deletingClientId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingClientId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
        $this->resetPage();
    }

    public function limpiarFiltroEspecial(): void
    {
        $this->filtro = 'todos';
        $this->resetPage();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Client>
     */
    private function baseQuery()
    {
        $query = Client::query();

        match ($this->filtro) {
            'activo', 'con_deuda', 'inactivo' => $query->where('status', $this->filtro),
            'vip' => $query->where('is_vip', true),
            'recurrente' => $query->where('is_recurrente', true),
            'nuevos' => $query->where('created_at', '>=', now()->subDays(90)),
            default => null,
        };

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        return $query;
    }

    public function render()
    {
        // Paginado a 10 por página: el accessor `projects_count` (COUNT
        // propio) y `total_facturado` (SUM de facturas) de Client generan 2
        // queries extra por fila — con la tabla acotada por paginación el
        // costo total por carga de página queda bajo control (ver footgun de
        // N+1 anotado en .superpowers/sdd/progress.md, heredado de Fase 3).
        $clients = $this->baseQuery()
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.clientes.index', [
            'clients' => $clients,
            'conteos' => $this->conteos(),
        ]);
    }
}
