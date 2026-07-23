<?php

namespace App\Http\Controllers;

use App\Livewire\Reportes\Index as ReportesIndex;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genera el reporte PDF de la pestaña "Reportes" de Finanzas: mismas 4
 * métricas/gráficas que la vista interactiva, servidas como tablas — dompdf
 * no ejecuta JS, así que no puede renderizar los canvas de Chart.js. Mismo
 * criterio que `FinanzasReportePdfController` (pestaña Ingresos), pero aquí
 * se instancia `Reportes\Index` directamente para reutilizar exactamente las
 * mismas queries que ya usa la vista, sin duplicarlas.
 */
class ReportesPdfController extends Controller
{
    public function __invoke(): Response
    {
        $reportes = new ReportesIndex();

        $pdf = Pdf::loadView('pdf.reportes-finanzas', [
            'resumen' => $reportes->resumen(),
            'ingresosPorMes' => $reportes->ingresosPorMes(),
            'facturasPorEstado' => $reportes->facturasPorEstado(),
            'topClientes' => $reportes->topClientes(),
        ]);

        return $pdf->download('reporte-finanzas-'.now()->format('Y-m-d').'.pdf');
    }
}
