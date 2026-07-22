<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genera el reporte PDF de la pestaña Ingresos de Finanzas (brief: "poder
 * descargar todo el reporte de la pestaña principal de facturas en formato
 * pdf"): totales de ingresos + listado completo de facturas.
 */
class FinanzasReportePdfController extends Controller
{
    public function __invoke(): Response
    {
        $invoices = Invoice::orderByDesc('issue_date')->get();

        $ingresosTotales = (float) Invoice::where('status', 'pagada')->sum('total');
        $ingresosDelMes = (float) Invoice::where('status', 'pagada')
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        $pdf = Pdf::loadView('pdf.finanzas-reporte', [
            'invoices' => $invoices,
            'ingresosTotales' => $ingresosTotales,
            'ingresosDelMes' => $ingresosDelMes,
        ]);

        return $pdf->download('reporte-finanzas-'.now()->format('Y-m-d').'.pdf');
    }
}
