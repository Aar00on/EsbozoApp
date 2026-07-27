<?php

namespace App\Livewire;

use App\Models\Card;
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
     * Admin ve los de todos (mismo criterio que el tablero admin); un
     * empleado solo ve los proyectos donde aparece como asignado — antes
     * esto no filtraba por usuario en absoluto y cualquiera veía los
     * proyectos activos de todos.
     *
     * @return BaseCollection<int, Project>
     */
    private function activeProjects(): BaseCollection
    {
        $query = Project::with('client');

        if (auth()->user()->role !== 'admin') {
            $query->whereHas('assignedUsers', fn ($q) => $q->where('users.id', auth()->id()));
        }

        return $query->get()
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
        // 'borrador' excluida a propósito: todavía no se emitió (ver
        // App\Models\Invoice::borradorDelMes()), no es un cobro pendiente
        // real todavía.
        return Invoice::whereNotIn('status', ['pagada', 'anulada', 'borrador'])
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
     * Widget "Meta Semanal": tareas (tarjetas del tablero) marcadas
     * "Completado" de lunes a viernes de la semana actual — no ingresos (brief:
     * "la meta semanal... debe ser por las tareas realizadas durante la
     * semana, de lunes a viernes"). Cuenta `Project::completed_at` (marcado
     * por `Tablero\Index::aplicarColumna()` al llegar a esa columna) MÁS
     * `Card::completed_at` (tarjetas sueltas movidas a una columna extra
     * marcada como "de cierre", ver `App\Models\BoardColumn`) — una tarea es
     * una tarea sin importar si tiene proyecto formal detrás o no.
     *
     * Rango fijo lunes→viernes (no `startOfWeek()/endOfWeek()`, que según
     * locale puede incluir el fin de semana) — sábado/domingo quedan fuera a
     * propósito, tal como pide el brief.
     *
     * Mismo criterio de visibilidad que {@see activeProjects()}: un admin ve
     * las tareas completadas de todos, un empleado solo las suyas.
     *
     * `chart` ya viene pre-armado (labels/values/colors) para que la vista
     * solo tenga que pasarlo a Chart.js sin recalcular nada.
     *
     * @return array{total: int, goal: int, percent: int, chart: array{labels: array<int, string>, values: array<int, int>, colors: array<int, string>}}
     */
    private function metaSemanal(): array
    {
        $start = now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $end = now()->startOfWeek(Carbon::MONDAY)->addDays(4)->endOfDay();

        $projectQuery = Project::whereBetween('completed_at', [$start, $end]);
        $cardQuery = Card::whereBetween('completed_at', [$start, $end]);

        if (auth()->user()->role !== 'admin') {
            $projectQuery->whereHas('assignedUsers', fn ($q) => $q->where('users.id', auth()->id()));
            $cardQuery->whereHas('assignedUsers', fn ($q) => $q->where('users.id', auth()->id()));
        }

        $fechasCompletadas = $projectQuery->pluck('completed_at')->concat($cardQuery->pluck('completed_at'));

        $porDia = $fechasCompletadas
            ->groupBy(fn (Carbon $fecha) => $fecha->toDateString())
            ->map(fn (BaseCollection $fechas) => $fechas->count());

        $labels = [];
        $values = [];
        $colors = [];

        foreach (CarbonPeriod::create($start, $end) as $day) {
            $labels[] = $day->translatedFormat('D');
            $values[] = (int) ($porDia[$day->toDateString()] ?? 0);
            $colors[] = $day->isToday() ? 'rgba(255,255,255,0.95)' : 'rgba(255,255,255,0.35)';
        }

        $total = array_sum($values);
        $goal = (int) config('esbozo.weekly_goal');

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
