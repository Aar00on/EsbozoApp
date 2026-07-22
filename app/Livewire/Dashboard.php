<?php

namespace App\Livewire;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Dashboard full-page: el propio Blade de este componente
 * (`resources/views/livewire/dashboard.blade.php`) declara los `<x-slot>`
 * (title/subtitle/search/actions) que Livewire reenvía automáticamente al
 * layout indicado abajo — no envolver ese Blade en `<x-app-layout>` de nuevo,
 * eso duplicaría el `<html>` (ver `PageComponentConfig`/`SupportPageComponents`
 * de Livewire, que ya hace ese envolvido).
 */
#[Layout('layouts.app')]
class Dashboard extends Component
{
    /**
     * Estados calculados de `Project::status` que cuentan como "proyecto
     * activo" para la tarjeta de métrica y la tabla de proyectos activos.
     *
     * @var array<int, string>
     */
    private const ACTIVE_PROJECT_STATUSES = ['En progreso', 'Revisión'];

    /**
     * Estados crudos de `Invoice::status` que cuentan como "pago pendiente".
     *
     * @var array<int, string>
     */
    private const PENDING_INVOICE_STATUSES = ['pendiente', 'vencida'];

    public function render()
    {
        $activeProjects = $this->activeProjects();

        return view('livewire.dashboard', [
            'totalClientes' => Client::count(),
            'clientesVariacion' => $this->clientesVariacion(),

            'proyectosActivosCount' => $activeProjects->count(),
            'proyectosActivos' => $activeProjects,

            'pagosPendientes' => $this->pagosPendientes(),

            'ingresosMensuales' => $this->ingresosDelMes(now()),
            'ingresosVariacion' => $this->ingresosVariacion(),

            'facturasCobradas' => $this->facturasCobradas(),
            'facturasPendientesPorCobrar' => $this->facturasPendientesPorCobrar(),

            'clientesResumen' => $this->clientesResumen(),

            'metaSemanal' => $this->metaSemanal(),
        ]);
    }

    /**
     * Proyectos con status calculado "En progreso" o "Revisión" (ver
     * `Project::status`, accessor de 5 precedencias — no se reimplementa esa
     * lógica aquí, solo se consume). Como el status no es una columna, no se
     * puede filtrar en SQL: se trae el set completo (no eliminado) con su
     * cliente precargado y se filtra en memoria. Ordenados por fecha límite
     * más próxima primero (más urgentes arriba).
     *
     * @return BaseCollection<int, Project>
     */
    private function activeProjects(): BaseCollection
    {
        return Project::with('client')
            ->get()
            ->filter(fn (Project $project): bool => in_array($project->status, self::ACTIVE_PROJECT_STATUSES, true))
            ->sortBy(fn (Project $project) => $project->due_date)
            ->values();
    }

    /**
     * Suma de facturas `pendiente` + `vencida` (no anuladas, no pagadas). Sin
     * % de variación: no existe una foto histórica de "pagos pendientes" de
     * meses anteriores (es un saldo vivo, no una serie temporal), así que
     * inventar una comparación aquí violaría la regla de no fabricar datos.
     */
    private function pagosPendientes(): float
    {
        return (float) Invoice::whereIn('status', self::PENDING_INVOICE_STATUSES)->sum('total');
    }

    /**
     * Ingresos del mes de `$reference`: suma de facturas `pagada` cuya
     * `issue_date` cae en ese mes calendario. No hay columna `paid_at` en el
     * esquema (ver migración de `invoices`), así que `issue_date` es la mejor
     * aproximación disponible sin inventar una fecha de pago que no existe.
     */
    private function ingresosDelMes(Carbon $reference): float
    {
        return (float) Invoice::where('status', 'pagada')
            ->whereBetween('issue_date', [$reference->copy()->startOfMonth(), $reference->copy()->endOfMonth()])
            ->sum('total');
    }

    /**
     * % de variación de ingresos mensuales vs el mes calendario anterior.
     * Si el mes anterior no tuvo ingresos pagados (sin dato previo real), se
     * oculta la flecha en vez de mostrar 0% o infinito.
     *
     * @return array{value: float, up: bool}|null
     */
    private function ingresosVariacion(): ?array
    {
        $actual = $this->ingresosDelMes(now());
        $anterior = $this->ingresosDelMes(now()->subMonthNoOverflow());

        return $this->percentChange($actual, $anterior);
    }

    /**
     * % de variación de clientes totales vs el cierre del mes anterior
     * (clientes creados antes del inicio del mes actual). Si no había ningún
     * cliente antes de este mes, se oculta la flecha.
     *
     * @return array{value: float, up: bool}|null
     */
    private function clientesVariacion(): ?array
    {
        $actual = Client::count();
        $anterior = Client::where('created_at', '<', now()->startOfMonth())->count();

        return $this->percentChange($actual, $anterior);
    }

    /**
     * Cálculo genérico de variación porcentual `$actual` vs `$anterior`.
     * Devuelve null (sin flecha) si no hay dato previo real (`$anterior` <= 0)
     * en vez de mostrar 0% o una división por cero — regla explícita del
     * brief de Fase 3.
     *
     * @return array{value: float, up: bool}|null
     */
    private function percentChange(float $actual, float $anterior): ?array
    {
        if ($anterior <= 0) {
            return null;
        }

        $delta = (($actual - $anterior) / $anterior) * 100;

        return [
            'value' => round(abs($delta)),
            'up' => $delta >= 0,
        ];
    }

    /**
     * Últimas 4 facturas ya cobradas (status pagada), por fecha de emisión
     * (desempate por id, más reciente primero). La vista usa el snapshot
     * `client_name` (no la relación `client`), así que no se precarga:
     * eager-load innecesario detectado en QA final (Fase 3 lo dejó anotado
     * como minor pendiente).
     *
     * @return Collection<int, Invoice>
     */
    private function facturasCobradas(): Collection
    {
        return Invoice::where('status', 'pagada')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->take(4)
            ->get();
    }

    /**
     * Últimas 4 facturas pendientes por cobrar (cualquier status que no sea
     * "pagada" ni "anulada" — pendiente/vencida/en_progreso), mismo criterio
     * de orden que {@see facturasCobradas()}.
     *
     * @return Collection<int, Invoice>
     */
    private function facturasPendientesPorCobrar(): Collection
    {
        return Invoice::whereNotIn('status', ['pagada', 'anulada'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->take(4)
            ->get();
    }

    /**
     * Vista previa de "Resumen de Clientes" (alcance "Todos"): los 4 clientes
     * más recientes. Los chips VIP/Nuevos no filtran esta vista localmente —
     * por diseño de Fase 3 (ver brief punto 4), cada chip navega directo a
     * `/clientes` con el query param correspondiente; el filtrado real vive
     * en Fase 4.
     *
     * @return Collection<int, Client>
     */
    private function clientesResumen(): Collection
    {
        return Client::latest()->take(4)->get();
    }

    /**
     * Widget "Meta Semanal": ingresos pagados de la semana actual (lunes a
     * domingo) vs `config('esbozo.weekly_goal')` (constante configurable sin
     * spec de datos, ver Fase 3 — Decisión #6), más la serie diaria para la
     * mini-gráfica de barras.
     *
     * `chart` ya viene pre-armado (labels/values/colors) para que la vista
     * solo tenga que pasarlo a Chart.js sin recalcular nada.
     *
     * @return array{total: float, goal: float, percent: int, chart: array{labels: array<int, string>, values: array<int, float>, colors: array<int, string>}}
     */
    private function metaSemanal(): array
    {
        $start = now()->startOfWeek();
        $end = now()->endOfWeek();

        $porDia = Invoice::where('status', 'pagada')
            ->whereBetween('issue_date', [$start, $end])
            ->get()
            ->groupBy(fn (Invoice $invoice) => $invoice->issue_date->toDateString())
            ->map(fn (Collection $invoices) => (float) $invoices->sum('total'));

        $labels = [];
        $values = [];
        $colors = [];

        foreach (CarbonPeriod::create($start, $end) as $day) {
            $labels[] = $day->translatedFormat('D');
            $values[] = (float) ($porDia[$day->toDateString()] ?? 0);
            $colors[] = $day->isToday() ? 'rgba(255,255,255,0.95)' : 'rgba(255,255,255,0.35)';
        }

        $total = array_sum($values);
        $goal = (float) config('esbozo.weekly_goal');

        return [
            'total' => $total,
            'goal' => $goal,
            'percent' => $goal > 0 ? (int) round(($total / $goal) * 100) : 0,
            'chart' => [
                'labels' => $labels,
                'values' => $values,
                'colors' => $colors,
            ],
        ];
    }
}
