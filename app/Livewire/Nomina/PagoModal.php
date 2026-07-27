<?php

namespace App\Livewire\Nomina;

use App\Models\Alert;
use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Nomina\Index`) para crear/editar un
 * pago de nómina. Mismo patrón que `App\Livewire\Facturas\ExpenseModal`.
 */
class PagoModal extends Component
{
    public ?int $paymentId = null;

    public ?int $userId = null;

    public string $concept = '';

    public string $amount = '';

    public string $paymentDate = '';

    public string $notes = '';

    public function mount(?int $paymentId = null, ?int $preselectedUserId = null): void
    {
        $this->paymentId = $paymentId;

        if ($paymentId === null) {
            $this->userId = $preselectedUserId;
            $this->paymentDate = now()->format('Y-m-d');

            return;
        }

        $payment = PayrollPayment::findOrFail($paymentId);

        $this->userId = $payment->user_id;
        $this->concept = $payment->concept;
        $this->amount = (string) $payment->amount;
        $this->paymentDate = $payment->payment_date->format('Y-m-d');
        $this->notes = (string) $payment->notes;
    }

    /**
     * @return Collection<int, User>
     */
    public function empleados(): Collection
    {
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'userId' => ['required', Rule::exists('users', 'id')],
            'concept' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paymentDate' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'userId.required' => 'Selecciona un empleado.',
            'userId.exists' => 'El empleado seleccionado no es válido.',
            'concept.required' => 'El concepto es obligatorio.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.min' => 'El monto debe ser mayor a 0.',
            'paymentDate.required' => 'La fecha de pago es obligatoria.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $wasCreated = $this->paymentId === null;
        $payment = $wasCreated ? new PayrollPayment : PayrollPayment::findOrFail($this->paymentId);

        $payment->fill([
            'user_id' => $this->userId,
            'concept' => $this->concept,
            'amount' => $this->amount,
            'payment_date' => $this->paymentDate,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        $payment->save();

        // Solo se notifica al registrar el pago (no en cada edición
        // posterior) — mismo criterio que ProyectoModal::guardar() notifica
        // solo a los responsables recién asignados, no en cada guardado.
        if ($wasCreated) {
            Alert::create([
                'user_id' => $payment->user_id,
                'title' => 'Pago de nómina registrado',
                'body' => sprintf(
                    'Se registró tu pago "%s" por $%s. Ya puedes descargar tu comprobante en "Mis pagos".',
                    $payment->concept,
                    number_format((float) $payment->amount, 2),
                ),
                'type' => 'pago_recibido',
                'related_type' => PayrollPayment::class,
                'related_id' => $payment->id,
            ]);
        }

        $this->dispatch('pago-guardado', paymentId: $payment->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-pago');
    }

    public function render()
    {
        return view('livewire.nomina.pago-modal', [
            'empleados' => $this->empleados(),
        ]);
    }
}
