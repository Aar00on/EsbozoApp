<?php

namespace App\Livewire\Facturas;

use App\Models\Alert;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de Facturación: tarjetas de Ingresos/Egresos + mini-CRUD
 * de egresos, tabla paginada + filtros (estado/cliente/fecha) + modal de
 * factura (3 secciones, items dinámicos) + acciones Marcar pagada / Anular /
 * Descargar PDF / Editar / Eliminar. Sigue el mismo patrón full-page que
 * `App\Livewire\Proyectos\Index` — ver
 * `resources/views/livewire/facturas/index.blade.php` para el comentario
 * extenso sobre el footgun de Livewire full-page (slots reactivos / modales
 * anidados fuera del `wire:id`).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(as: 'cliente', except: '')]
    public string $clienteId = '';

    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';

    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';

    public bool $showFormModal = false;

    public ?int $editingInvoiceId = null;

    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingInvoiceId = null;

    public bool $showAnularModal = false;

    public ?int $anulandoInvoiceId = null;

    public bool $showExpenseModal = false;

    public ?int $editingExpenseId = null;

    public int $expenseFormNonce = 0;

    public bool $showExpenseDeleteModal = false;

    public ?int $deletingExpenseId = null;

    public ?string $flashMessage = null;

    /**
     * Valores crudos de `Invoice::status` en el orden que deben aparecer en
     * el dropdown de filtro (value => label humanizado).
     *
     * @return array<string, string>
     */
    public function estadosDisponibles(): array
    {
        return [
            'pagada' => 'Pagada',
            'pendiente' => 'Pendiente',
            'vencida' => 'Vencida',
            'en_progreso' => 'En progreso',
            'anulada' => 'Anulada',
        ];
    }

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    public function updatedSearch(): void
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
        $this->reset(['search', 'estado', 'clienteId', 'fechaDesde', 'fechaHasta']);
        $this->resetPage();
    }

    public function crear(): void
    {
        $this->editingInvoiceId = null;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function editar(int $invoiceId): void
    {
        $this->editingInvoiceId = $invoiceId;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    #[On('factura-guardada')]
    public function onFacturaGuardada(int $invoiceId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingInvoiceId = null;
        $this->flashMessage = $wasCreated ? 'Factura creada correctamente.' : 'Factura actualizada correctamente.';
    }

    #[On('cerrar-modal-factura')]
    public function cerrarModalFactura(): void
    {
        $this->showFormModal = false;
        $this->editingInvoiceId = null;
    }

    public function confirmarEliminar(int $invoiceId): void
    {
        $this->deletingInvoiceId = $invoiceId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingInvoiceId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Invoice`).
     */
    public function eliminar(): void
    {
        if ($this->deletingInvoiceId) {
            Invoice::find($this->deletingInvoiceId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingInvoiceId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
        $this->resetPage();
    }

    /**
     * Confirmación con modal de marca (mismo patrón que "Eliminar"), no
     * `wire:confirm` nativo del navegador — deviation conocida #2 del brief
     * de fidelidad de diseño. El texto dentro del modal deja explícito que
     * anula, no elimina.
     */
    public function confirmarAnular(int $invoiceId): void
    {
        $this->anulandoInvoiceId = $invoiceId;
        $this->showAnularModal = true;
    }

    public function cancelarAnular(): void
    {
        $this->showAnularModal = false;
        $this->anulandoInvoiceId = null;
    }

    /**
     * Acción de negocio distinta a eliminar: cambia `status` a `anulada` sin
     * borrar el registro (brief Fase 5, punto 4).
     */
    public function anular(): void
    {
        $invoice = $this->anulandoInvoiceId ? Invoice::find($this->anulandoInvoiceId) : null;

        if ($invoice && $invoice->status !== 'anulada') {
            $invoice->status = 'anulada';
            $invoice->save();

            $this->flashMessage = 'Factura anulada correctamente.';
        }

        $this->showAnularModal = false;
        $this->anulandoInvoiceId = null;
    }

    /**
     * Marca la factura como pagada y genera la Alert `pago_recibido`
     * correspondiente (brief Fase 5, punto 6). `InvoiceObserver::saved()`
     * (ya cableado desde Fase 1) recalcula el estado de deuda del cliente en
     * la misma operación.
     */
    public function marcarPagada(int $invoiceId): void
    {
        $invoice = Invoice::find($invoiceId);

        if (! $invoice || $invoice->status === 'pagada') {
            return;
        }

        $invoice->status = 'pagada';
        $invoice->save();

        Alert::create([
            'user_id' => null,
            'title' => 'Pago recibido',
            'body' => sprintf(
                'Se recibió el pago de la factura %s por $%s de %s.',
                $invoice->code,
                number_format((float) $invoice->total, 2),
                $invoice->client_name,
            ),
            'type' => 'pago_recibido',
            'related_type' => Invoice::class,
            'related_id' => $invoice->id,
        ]);

        $this->flashMessage = 'Factura marcada como pagada.';
    }

    public function crearEgreso(): void
    {
        $this->editingExpenseId = null;
        $this->expenseFormNonce++;
        $this->showExpenseModal = true;
    }

    public function editarEgreso(int $expenseId): void
    {
        $this->editingExpenseId = $expenseId;
        $this->expenseFormNonce++;
        $this->showExpenseModal = true;
    }

    #[On('egreso-guardado')]
    public function onEgresoGuardado(int $expenseId, bool $wasCreated): void
    {
        $this->showExpenseModal = false;
        $this->editingExpenseId = null;
        $this->flashMessage = $wasCreated ? 'Egreso registrado correctamente.' : 'Egreso actualizado correctamente.';
    }

    #[On('cerrar-modal-egreso')]
    public function cerrarModalEgreso(): void
    {
        $this->showExpenseModal = false;
        $this->editingExpenseId = null;
    }

    public function confirmarEliminarEgreso(int $expenseId): void
    {
        $this->deletingExpenseId = $expenseId;
        $this->showExpenseDeleteModal = true;
    }

    public function cancelarEliminarEgreso(): void
    {
        $this->showExpenseDeleteModal = false;
        $this->deletingExpenseId = null;
    }

    public function eliminarEgreso(): void
    {
        if ($this->deletingExpenseId) {
            Expense::find($this->deletingExpenseId)?->delete();
        }

        $this->showExpenseDeleteModal = false;
        $this->deletingExpenseId = null;
        $this->flashMessage = 'Egreso eliminado correctamente.';
    }

    /**
     * @return Builder<Invoice>
     */
    private function baseQuery()
    {
        $query = Invoice::query();

        if ($this->estado !== '') {
            $query->where('status', $this->estado);
        }

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->fechaDesde !== '') {
            $query->whereDate('issue_date', '>=', $this->fechaDesde);
        }

        if ($this->fechaHasta !== '') {
            $query->whereDate('issue_date', '<=', $this->fechaHasta);
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('code', 'like', '%'.$this->search.'%')
                    ->orWhere('client_name', 'like', '%'.$this->search.'%');
            });
        }

        return $query;
    }

    public function render()
    {
        $invoices = $this->baseQuery()->orderByDesc('issue_date')->paginate(10);

        $ingresosTotales = (float) Invoice::where('status', 'pagada')->sum('total');
        $ultimaFacturaPagada = Invoice::where('status', 'pagada')->latest('updated_at')->first();
        $ingresosActualizadoHace = $ultimaFacturaPagada
            ? $ultimaFacturaPagada->updated_at->locale('es')->diffForHumans()
            : 'sin pagos registrados aún';

        // "Del mes" = facturas marcadas pagadas dentro del mes en curso (mismo
        // criterio temporal — updated_at — que ya usa $ingresosActualizadoHace).
        $ingresosDelMes = (float) Invoice::where('status', 'pagada')
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        $egresosTotales = (float) Expense::sum('amount');

        $egresosDelMes = (float) Expense::query()
            ->whereBetween('date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        $egresosRecientes = Expense::query()
            ->whereBetween('date', [now()->startOfMonth(), now()->endOfMonth()])
            ->orderByDesc('date')
            ->get();

        return view('livewire.facturas.index', [
            'invoices' => $invoices,
            'ingresosTotales' => $ingresosTotales,
            'ingresosDelMes' => $ingresosDelMes,
            'ingresosActualizadoHace' => $ingresosActualizadoHace,
            'egresosTotales' => $egresosTotales,
            'egresosDelMes' => $egresosDelMes,
            'egresosRecientes' => $egresosRecientes,
        ]);
    }
}
