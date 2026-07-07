<?php

namespace App\Livewire\Facturas;

use App\Models\Expense;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Facturas\Index`) para el mini-CRUD de
 * egresos (Decisión de spec #4 del brief Fase 5: registro manual simple
 * sobre la tabla `expenses` ya existente desde Fase 1). Mismo patrón que
 * `App\Livewire\Clientes\ClienteModal`.
 */
class ExpenseModal extends Component
{
    public ?int $expenseId = null;

    public string $concept = '';

    public string $amount = '';

    public string $date = '';

    public function mount(?int $expenseId = null): void
    {
        $this->expenseId = $expenseId;

        if ($expenseId === null) {
            $this->date = now()->format('Y-m-d');

            return;
        }

        $expense = Expense::findOrFail($expenseId);

        $this->concept = $expense->concept;
        $this->amount = (string) $expense->amount;
        $this->date = $expense->date->format('Y-m-d');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'concept' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'concept.required' => 'El concepto es obligatorio.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.min' => 'El monto debe ser mayor a 0.',
            'date.required' => 'La fecha es obligatoria.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $wasCreated = $this->expenseId === null;
        $expense = $wasCreated ? new Expense : Expense::findOrFail($this->expenseId);

        $expense->fill([
            'concept' => $this->concept,
            'amount' => $this->amount,
            'date' => $this->date,
        ]);

        $expense->save();

        $this->dispatch('egreso-guardado', expenseId: $expense->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-egreso');
    }

    public function render()
    {
        return view('livewire.facturas.expense-modal');
    }
}
