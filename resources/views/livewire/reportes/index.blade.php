{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Fase 3 en .superpowers/sdd/progress.md). El layout se aplica vía
    #[Layout('layouts.app')] en App\Livewire\Reportes\Index.

    ⚠️ Footgun heredado de Fase 3 (Chart.js/Alpine): x-init puede ejecutarse
    dos veces sobre el mismo nodo en el arranque de Livewire. Las 4 gráficas
    de abajo aplican la misma guarda `Chart.getChart(canvas)?.destroy()` antes
    de crear la instancia nueva — ver `resources/views/livewire/dashboard.blade.php`
    para el patrón original.
--}}
<x-slot name="title">Reportes</x-slot>
<x-slot name="subtitle">Métricas del negocio derivadas de clientes, proyectos y facturas.</x-slot>

<div class="space-y-6">
    {{-- Tarjetas de resumen --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <x-metric-card
            icon="wallet"
            icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
            label="Ingresos Totales (Pagadas)"
            :value="'$'.number_format($resumen['ingresosTotales'], 2)"
        />
        <x-metric-card
            icon="chart"
            icon-class="bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300"
            label="Total Facturado Histórico"
            :value="'$'.number_format($resumen['totalFacturadoHistorico'], 2)"
        />
        <x-metric-card
            icon="users"
            icon-class="bg-orange-50 text-orange-500 dark:bg-orange-500/15 dark:text-orange-300"
            label="Cliente Con Mayor Facturación"
            :value="$resumen['clienteTopNombre'] ? $resumen['clienteTopNombre'].' ($'.number_format($resumen['clienteTopMonto'], 2).')' : 'Sin datos'"
        />
        <x-metric-card
            icon="folder"
            icon-class="bg-purple-50 text-purple-500 dark:bg-purple-500/15 dark:text-purple-300"
            label="Proyecto Más Rentable"
            :value="$resumen['proyectoTopNombre'] ? $resumen['proyectoTopNombre'].' ($'.number_format($resumen['proyectoTopMonto'], 2).')' : 'Sin datos'"
        />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Ingresos por mes (últimos 12 meses) --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Ingresos por Mes</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Últimos 12 meses, facturas pagadas.</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @js($ingresosPorMes['labels']),
                                datasets: [{
                                    label: 'Ingresos',
                                    data: @js($ingresosPorMes['values']),
                                    backgroundColor: '#f97316',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { ticks: { color: theme.ticks }, grid: { color: theme.grid } },
                                    y: { beginAtZero: true, ticks: { callback: (v) => '$' + v, color: theme.ticks }, grid: { color: theme.grid } },
                                },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        {{-- Top 5 clientes por facturación --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Top 5 Clientes por Facturación</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Suma de facturas no anuladas (Client::total_facturado).</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @js($topClientes['labels']),
                                datasets: [{
                                    label: 'Total facturado',
                                    data: @js($topClientes['values']),
                                    backgroundColor: '#6366f1',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                }],
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { beginAtZero: true, ticks: { callback: (v) => '$' + v, color: theme.ticks }, grid: { color: theme.grid } },
                                    y: { ticks: { color: theme.ticks }, grid: { color: theme.grid } },
                                },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        {{-- Proyectos por estado --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Proyectos por Estado</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Distribución según Project::status.</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'doughnut',
                            data: {
                                labels: @js($proyectosPorEstado['labels']),
                                datasets: [{
                                    data: @js($proyectosPorEstado['values']),
                                    backgroundColor: @js($proyectosPorEstado['colors']),
                                    borderWidth: 0,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { color: theme.legend } } },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        {{-- Facturas por estado --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Facturas por Estado</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Distribución según Invoice.status.</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'doughnut',
                            data: {
                                labels: @js($facturasPorEstado['labels']),
                                datasets: [{
                                    data: @js($facturasPorEstado['values']),
                                    backgroundColor: @js($facturasPorEstado['colors']),
                                    borderWidth: 0,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { color: theme.legend } } },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>
    </div>
</div>
