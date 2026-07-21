<?php

namespace App\Livewire\Nomina;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * "Mis pagos" (ruta `/mis-pagos`, sin middleware admin): cada usuario ve y
 * descarga SOLO su propio historial de pagos de nómina — brief: "que solo
 * sea visible para ese usuario en cuestión". La gestión completa (todos los
 * empleados) sigue siendo exclusiva de `App\Livewire\Nomina\Index`
 * (admin-only). El PDF de cada comprobante se descarga vía
 * `PayrollPaymentPdfController`, que además reafirma esta misma regla de
 * autorización a nivel de servidor (no solo ocultando el enlace en la UI).
 */
#[Layout('layouts.app')]
class MisPagos extends Component
{
    use WithPagination;

    public function render()
    {
        $pagos = auth()->user()
            ->payrollPayments()
            ->orderByDesc('payment_date')
            ->paginate(10);

        return view('livewire.nomina.mis-pagos', [
            'pagos' => $pagos,
        ]);
    }
}
