<?php

namespace App\Livewire\Nomina;

use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Attributes\Url;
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

    /**
     * Histórico de pagos por año/mes (brief: "debe crearse un histórico de
     * nóminas por mes y año"), mismo patrón que el histórico de facturas en
     * `App\Livewire\Facturas\Index`.
     */
    #[Url(as: 'anio', except: '')]
    public string $anioFiltro = '';

    #[Url(as: 'mes', except: '')]
    public string $mesFiltro = '';

    /**
     * "Debe haber una opción en cada pestaña que permita ocultar los montos"
     * — mismo toggle que en Finanzas, aquí aplicado a los salarios y pagos.
     */
    #[Session]
    public bool $montosOcultos = false;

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
        // El "Asistente IA" (App\Services\AsistenteIA) es una cuenta de
        // sistema, no un empleado — no debe aparecer en nómina.
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name', 'role', 'status', 'salary']);
    }

    /**
     * Años con al menos un pago de nómina registrado, más reciente primero.
     *
     * @return array<int, int>
     */
    public function aniosDisponibles(): array
    {
        return PayrollPayment::query()
            ->pluck('payment_date')
            ->map(fn ($fecha) => $fecha->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function mesesDisponibles(): array
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
    }

    public function updatedAnioFiltro(): void
    {
        $this->resetPage();
    }

    public function updatedMesFiltro(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['anioFiltro', 'mesFiltro']);
        $this->resetPage();
    }

    public function toggleMontosOcultos(): void
    {
        $this->montosOcultos = ! $this->montosOcultos;
    }

    public function mostrarOMascara(string $montoFormateado): string
    {
        return $this->montosOcultos ? '••••••' : $montoFormateado;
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
        $pagosQuery = PayrollPayment::query()->with('user');

        if ($this->anioFiltro !== '') {
            $pagosQuery->whereYear('payment_date', $this->anioFiltro);
        }

        if ($this->mesFiltro !== '') {
            $pagosQuery->whereMonth('payment_date', $this->mesFiltro);
        }

        $pagos = $pagosQuery->orderByDesc('payment_date')->paginate(10);

        $nominaMensualEstimada = (float) User::where('status', 'activo')->where('is_bot', false)->sum('salary');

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
