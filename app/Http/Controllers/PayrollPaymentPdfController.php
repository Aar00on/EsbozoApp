<?php

namespace App\Http\Controllers;

use App\Models\PayrollPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genera el comprobante de pago de nómina en PDF (ruta
 * `/nomina/pagos/{payrollPayment}/pdf`). Visible solo para el admin o el
 * empleado dueño del pago — el mismo criterio de "solo visible para ese
 * usuario en cuestión" que ya aplica en `App\Livewire\Nomina\MisPagos`.
 */
class PayrollPaymentPdfController extends Controller
{
    public function __invoke(PayrollPayment $payrollPayment): Response
    {
        $payrollPayment->load('user');

        abort_unless(
            auth()->user()->role === 'admin' || $payrollPayment->user_id === auth()->id(),
            403,
            'No tienes permiso para ver este comprobante.'
        );

        $pdf = Pdf::loadView('pdf.nomina-pago', ['payment' => $payrollPayment]);

        return $pdf->download("comprobante-pago-{$payrollPayment->id}.pdf");
    }
}
