<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genera el PDF descargable de una factura (brief Fase 5, punto 5):
 * plantilla con logo Esbozo, datos snapshot, tabla de items, total y estado.
 * Ruta `/facturas/{invoice}/pdf`.
 */
class InvoicePdfController extends Controller
{
    public function __invoke(Invoice $invoice): Response
    {
        $invoice->load('items');

        $pdf = Pdf::loadView('pdf.factura', ['invoice' => $invoice]);

        return $pdf->download("{$invoice->code}.pdf");
    }
}
