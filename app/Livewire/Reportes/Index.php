<?php

namespace App\Livewire\Reportes;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Reportes (versión simple, Fase 6b): reemplaza el placeholder de
 * `reportes.index`. 4 gráficas Chart.js + tarjetas de resumen, todo derivado
 * de queries sobre datos ya existentes — no se agrega ninguna tabla/columna
 * nueva (brief punto 4: "sin config nueva").
 *
 * Decisión de fecha para "ingresos por mes" (documentada, brief punto 21):
 * `Invoice` no tiene columna `paid_at` (ver migración) — se usa `issue_date`
 * como proxy de "fecha de pago", exactamente el mismo criterio que
 * `App\Livewire\Dashboard::ingresosDelMes()` ya documentó y aplicó en Fase 3
 * para "Ingresos Mensuales"/"Meta Semanal". Mismo criterio, no una decisión
 * nueva.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    /**
     * Los 5 estados calculados de `Project::status` en el orden fijo en que
     * deben aparecer en la dona (incluso si algún estado tiene 0 proyectos).
     *
     * @var array<int, string>
     */
    private const PROJECT_STATUSES = ['Atrasado', 'Revisión', 'Pendiente', 'En progreso', 'Completado'];

    /**
     * Los 5 valores crudos de la columna `Invoice.status`, mismo criterio.
     *
     * @var array<int, string>
     */
    private const INVOICE_STATUSES = ['pagada', 'pendiente', 'vencida', 'en_progreso', 'anulada'];

    /**
     * Colores hex por estado — deben mantenerse sincronizados manualmente con
     * `App\View\Components\Badge::MAP` (mismas clases Tailwind, ver brief
     * punto 22/23 "mismos colores que <x-badge>"). Chart.js necesita valores
     * de color reales (hex/rgba), no puede consumir clases Tailwind
     * directamente, así que no hay forma de reutilizar `Badge` en código, solo
     * en criterio de color.
     *
     * @var array<string, string>
     */
    private const STATUS_COLORS = [
        // Proyectos.
        'Atrasado' => '#dc2626',      // red-600
        'Revisión' => '#d97706',      // amber-600
        'Pendiente' => '#d97706',     // amber-600 (Badge ya comparte este color con "Revisión" — heredado, no es nuevo)
        'En progreso' => '#2563eb',   // blue-600
        'Completado' => '#059669',    // emerald-600

        // Facturas (valores crudos de columna).
        'pagada' => '#059669',        // emerald-600
        'pendiente' => '#d97706',     // amber-600
        'vencida' => '#dc2626',       // red-600
        'en_progreso' => '#2563eb',   // blue-600 (mismo azul que "En progreso" de Project — mezcla de semántica ya anotada desde Fase 3)
        'anulada' => '#6b7280',       // gray-500
    ];

    /**
     * Etiquetas legibles para los valores crudos de `Invoice.status` — mismo
     * mapeo que `App\Livewire\Facturas\Index` (no se reimporta esa clase solo
     * por esta constante para no acoplar módulos; es el mismo criterio ya
     * establecido en Fase 5).
     *
     * @var array<string, string>
     */
    private const INVOICE_STATUS_LABELS = [
        'pagada' => 'Pagada',
        'pendiente' => 'Pendiente',
        'vencida' => 'Vencida',
        'en_progreso' => 'En progreso',
        'anulada' => 'Anulada',
    ];

    /**
     * Memoización de {@see topClientesOrdenados()} — `resumen()` y
     * `topClientes()` la necesitan en el mismo `render()` (hallazgo de
     * revisión Fase 6b: sin esto, el barrido completo de clientes + N
     * queries de suma por cliente se repetía dos veces por request). No es
     * una propiedad pública de Livewire: solo vive dentro del ciclo de vida
     * de un mismo request/instancia, nunca se hidrata entre requests.
     *
     * @var Collection<int, Client>|null
     */
    private ?Collection $topClientesOrdenadosCache = null;

    public function render()
    {
        return view('livewire.reportes.index', [
            'resumen' => $this->resumen(),
            'ingresosPorMes' => $this->ingresosPorMes(),
            'proyectosPorEstado' => $this->proyectosPorEstado(),
            'facturasPorEstado' => $this->facturasPorEstado(),
            'topClientes' => $this->topClientes(),
        ]);
    }

    /**
     * Tarjetas de resumen (brief: "3-4 métricas coherentes... prioriza
     * reutilizar accessors/queries ya existentes").
     *
     * @return array<string, mixed>
     */
    private function resumen(): array
    {
        $topClientes = $this->topClientesOrdenados();
        $clienteTop = $topClientes->first();

        $proyectoTop = Project::query()
            ->orderByDesc('estimated_cost')
            ->first();

        return [
            'ingresosTotales' => (float) Invoice::where('status', 'pagada')->sum('total'),
            // Misma regla de negocio que Client::total_facturado (excluye
            // anuladas), pero a nivel global — no existe un accessor global
            // equivalente, así que se agrega directo en vez de sumar el
            // accessor por-cliente en un loop (misma fórmula, sin loop N+1).
            'totalFacturadoHistorico' => (float) Invoice::where('status', '!=', 'anulada')->sum('total'),
            'clienteTopNombre' => $clienteTop?->name,
            'clienteTopMonto' => $clienteTop?->total_facturado ?? 0.0,
            'proyectoTopNombre' => $proyectoTop?->name,
            'proyectoTopMonto' => (float) ($proyectoTop?->estimated_cost ?? 0),
        ];
    }

    /**
     * Ingresos por mes (últimos 12 meses, incluido el actual): suma de
     * `Invoice.total` con `status = 'pagada'`, agrupada por mes de
     * `issue_date` (ver decisión de fecha documentada en la clase). Se
     * inicializan los 12 meses en 0 primero para que el eje X siempre tenga
     * 12 puntos aunque algún mes no tenga facturas pagadas.
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function ingresosPorMes(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $end = now()->endOfMonth();

        $porMes = Invoice::where('status', 'pagada')
            ->whereBetween('issue_date', [$start, $end])
            ->get()
            ->groupBy(fn (Invoice $invoice) => $invoice->issue_date->format('Y-m'))
            ->map(fn (Collection $invoices) => (float) $invoices->sum('total'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < 12; $i++) {
            $mes = $start->copy()->addMonths($i);
            $clave = $mes->format('Y-m');

            $labels[] = $mes->locale('es')->translatedFormat('M Y');
            $values[] = (float) ($porMes[$clave] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Proyectos por estado (dona): distribución de `Project::status`
     * (accessor calculado, ver `App\Models\Project`) — no se reimplementa la
     * fórmula de 5 niveles, solo se cuenta. Como el status no es columna, se
     * trae la colección completa (no eliminada) y se cuenta en memoria, mismo
     * patrón que `App\Livewire\Dashboard::activeProjects()`.
     *
     * @return array{labels: array<int, string>, values: array<int, int>, colors: array<int, string>}
     */
    private function proyectosPorEstado(): array
    {
        $conteos = Project::all()
            ->countBy(fn (Project $project): string => $project->status);

        $labels = self::PROJECT_STATUSES;
        $values = array_map(fn (string $estado): int => (int) ($conteos[$estado] ?? 0), $labels);
        $colors = array_map(fn (string $estado): string => self::STATUS_COLORS[$estado], $labels);

        return ['labels' => $labels, 'values' => $values, 'colors' => $colors];
    }

    /**
     * Facturas por estado (dona): distribución de `Invoice.status` (columna
     * real, a diferencia de `Project::status`) — sí se puede agrupar en SQL
     * directamente sin reimplementar ningún cálculo.
     *
     * @return array{labels: array<int, string>, values: array<int, int>, colors: array<int, string>}
     */
    private function facturasPorEstado(): array
    {
        $conteos = Invoice::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = array_map(fn (string $estado): string => self::INVOICE_STATUS_LABELS[$estado], self::INVOICE_STATUSES);
        $values = array_map(fn (string $estado): int => (int) ($conteos[$estado] ?? 0), self::INVOICE_STATUSES);
        $colors = array_map(fn (string $estado): string => self::STATUS_COLORS[$estado], self::INVOICE_STATUSES);

        return ['labels' => $labels, 'values' => $values, 'colors' => $colors];
    }

    /**
     * Top 5 clientes por facturación (barras): usa directamente el accessor
     * `Client::total_facturado` (Fase 1) — no se reimplementa el cálculo. El
     * accessor no es una columna (suma facturas no anuladas por cliente), así
     * que no se puede ordenar en SQL: se trae la colección completa (a esta
     * escala, decenas de clientes, es aceptable — mismo criterio que
     * `Dashboard`/`ScanNotifications` ya documentaron para otros accessors).
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function topClientes(): array
    {
        $top5 = $this->topClientesOrdenados()->take(5);

        return [
            'labels' => $top5->pluck('name')->all(),
            'values' => $top5->map(fn (Client $client): float => (float) $client->total_facturado)->all(),
        ];
    }

    /**
     * @return Collection<int, Client>
     */
    private function topClientesOrdenados(): Collection
    {
        return $this->topClientesOrdenadosCache ??= Client::all()
            ->sortByDesc(fn (Client $client): float => (float) $client->total_facturado)
            ->values();
    }
}
