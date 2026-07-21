<?php

namespace App\Livewire\Nomina;

use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Apartado de Nómina (dentro de la sección de Facturación y finanzas, ruta
 * admin-only `/nomina`): directorio de empleados con salario editable +
 * historial de pagos con mini-CRUD. Sigue el mismo patrón full-page que
 * `App\Livewire\Facturas\Index` (tarjetas resumen + tabla paginada + modal
 * anidado) — ver footgun de Livewire full-page documentado ahí.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public bool $showPagoModal = false;

    public ?int $editingPaymentId = null;

    public ?int $preselectedUserId = null;

    public int $pagoModalNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingPaymentId = null;

    public ?string $flashMessage = null;

    /**
     * @return Collection<int, User>
     */
    public function empleados(): Collection
    {
        return User::orderBy('name')->get(['id', 'name', 'role', 'status', 'salary']);
    }

    /**
     * Actualiza el salario de un empleado en línea (input editable por fila,
     * sin modal — más simple para un solo campo numérico).
     */
    public function actualizarSalario(int $userId, string $value): void
    {
        $validated = filter_var(str_replace(',', '', $value), FILTER_VALIDATE_FLOAT);

        if ($validated === false || $validated < 0) {
            $this->flashMessage = 'El salario debe ser un número válido.';

            return;
        }

        $user = User::find($userId);
        $user?->update(['salary' => $validated]);
        $this->flashMessage = 'Salario actualizado correctamente.';
    }

    public function registrarPago(?int $userId = null): void
    {
        $this->editingPaymentId = null;
        $this->preselectedUserId = $userId;
        $this->pagoModalNonce++;
        $this->showPagoModal = true;
    }

    public function editarPago(int $paymentId): void
    {
        $this->editingPaymentId = $paymentId;
        $this->preselectedUserId = null;
        $this->pagoModalNonce++;
        $this->showPagoModal = true;
    }

    #[On('pago-guardado')]
    public function onPagoGuardado(int $paymentId, bool $wasCreated): void
    {
        $this->showPagoModal = false;
        $this->flashMessage = $wasCreated ? 'Pago registrado correctamente.' : 'Pago actualizado correctamente.';
        $this->resetPage();
    }

    #[On('cerrar-modal-pago')]
    public function cerrarModalPago(): void
    {
        $this->showPagoModal = false;
    }

    public function confirmarEliminarPago(int $paymentId): void
    {
        $this->deletingPaymentId = $paymentId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminarPago(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPaymentId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en `PayrollPayment`).
     */
    public function eliminarPago(): void
    {
        if ($this->deletingPaymentId) {
            PayrollPayment::find($this->deletingPaymentId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingPaymentId = null;
        $this->flashMessage = 'Pago eliminado correctamente.';
        $this->resetPage();
    }

    public function render()
    {
        $pagos = PayrollPayment::query()->with('user')->orderByDesc('payment_date')->paginate(10);

        $nominaMensualEstimada = (float) User::where('status', 'activo')->sum('salary');

        $pagadoEsteMes = (float) PayrollPayment::query()
            ->whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        $pagadoHistorico = (float) PayrollPayment::sum('amount');

        return view('livewire.nomina.index', [
            'empleados' => $this->empleados(),
            'pagos' => $pagos,
            'nominaMensualEstimada' => $nominaMensualEstimada,
            'pagadoEsteMes' => $pagadoEsteMes,
            'pagadoHistorico' => $pagadoHistorico,
        ]);
    }
}
