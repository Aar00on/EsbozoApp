{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/tablero/index.blade.php, mismo patrón aquí:
    drag & drop SortableJS + modal de tarjeta anidado dentro de este mismo
    <div> raíz).
--}}
<x-slot name="title">Tablero de proyectos</x-slot>
<x-slot name="subtitle">Vista general de todos los proyectos, sin importar quién esté asignado</x-slot>

<div class="space-y-6">
    <a href="{{ route('proyectos.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
        Volver a proyectos
    </a>

    {{--
        Proyectos por estado (dona, admin-only): mismo bloque que
        resources/views/livewire/proyectos/index.blade.php — se repite aquí
        para que el admin la vea también si entra directo por "Tablero" en
        vez de por "Gestión de proyectos" (ver Project::estadisticasPorEstado()).
        Mismo footgun de Chart.js/Alpine ya documentado ahí: la guarda
        `Chart.getChart(canvas)?.destroy()` evita instancias duplicadas.
    --}}
    <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Proyectos por estado</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Distribución según Project::status (todos los proyectos, sin filtros).</p>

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

    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        {{-- Filtro + gestión de tableros nombrados --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4 flex-1">
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 shrink-0">Tablero</label>
                <select wire:model.live="boardIdFiltro" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los tableros</option>
                    @foreach ($tableros as $tablero)
                        <option value="{{ $tablero->id }}">{{ $tablero->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach ($tableros as $tablero)
                    <div wire:key="tablero-chip-{{ $tablero->id }}" class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 px-2 py-1">
                        <input
                            type="text"
                            value="{{ $tablero->name }}"
                            x-on:change="$wire.renombrarTablero({{ $tablero->id }}, $event.target.value)"
                            class="w-28 rounded-full border-0 bg-transparent text-xs font-semibold text-gray-700 dark:text-gray-200 focus:ring-1 focus:ring-primary-400"
                        >
                    </div>
                @endforeach
            </div>

            <form wire:submit.prevent="crearTablero" class="mt-3 flex items-center gap-2">
                <input type="text" wire:model="nuevoTableroNombre" placeholder="Nombre del nuevo tablero" class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                <button type="submit" class="inline-flex items-center gap-1 rounded-full bg-primary-500 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    Tablero
                </button>
            </form>
            @error('nuevoTableroNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Tableros personales de cada empleado --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4 w-full lg:w-72">
            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tableros por empleado</label>
            <div class="mt-2 max-h-32 overflow-y-auto space-y-1">
                @foreach ($empleados as $empleado)
                    <a href="{{ route('tablero.index', $empleado) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        {{ $empleado->name }}
                        <x-icon name="chevron-right" class="h-3.5 w-3.5 text-gray-400" />
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="-mx-6 sm:mx-0 overflow-x-auto pb-4">
        <div class="flex gap-4 px-6 sm:px-0 items-start" style="min-width: max-content;">
            @foreach ($columnas as $columna => $proyectos)
                @php $meta = \App\Livewire\Tablero\Index::columnaMeta()[$columna]; @endphp
                <div class="w-80 shrink-0">
                    <div class="flex items-center justify-between px-1 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full {{ $meta['dot'] }}"></span>
                            <h3 class="text-sm font-bold {{ $meta['header'] }}">{{ $columna }}</h3>
                        </div>
                        <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $proyectos->count() }}</span>
                    </div>

                    <div
                        x-data
                        x-init="
                            new Sortable($el, {
                                group: 'tablero-admin',
                                animation: 150,
                                ghostClass: 'opacity-40',
                                dragClass: 'rotate-1',
                                onEnd: (evt) => {
                                    const projectId = evt.item.dataset.projectId;
                                    const destino = evt.to.dataset.columna;
                                    $wire.moverColumna(parseInt(projectId), destino);
                                },
                            })
                        "
                        data-columna="{{ $columna }}"
                        class="min-h-[160px] space-y-3 rounded-2xl border-t-4 {{ $meta['border'] }} bg-gray-50 dark:bg-gray-900/40 p-3"
                    >
                        @forelse ($proyectos as $project)
                            @php
                                $isOverdue = $project->due_date !== null
                                    && $project->due_date->lt(\Carbon\Carbon::today())
                                    && $project->progress < 100;
                            @endphp
                            <div
                                wire:key="tablero-admin-card-{{ $project->id }}"
                                data-project-id="{{ $project->id }}"
                                class="group cursor-grab active:cursor-grabbing rounded-xl bg-white dark:bg-gray-800 dark:ring-1 dark:ring-white/10 p-4 shadow-sm hover:shadow-md transition-shadow"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('proyectos.show', $project) }}" class="font-semibold text-sm text-gray-900 dark:text-gray-100 group-hover:text-primary-500 transition-colors">
                                        {{ $project->name }}
                                    </a>
                                    @if ($isOverdue)
                                        <x-badge status="Atrasado" />
                                    @endif
                                </div>

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $project->client->name }} &middot; {{ $project->board?->name }}</p>

                                @if ($project->labels->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($project->labels as $label)
                                            <span wire:key="tablero-admin-label-{{ $project->id }}-{{ $label->id }}" class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $label->color_classes }}">
                                                {{ $label->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mt-3 flex items-center gap-2">
                                    <div class="h-1.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700">
                                        <div class="h-1.5 rounded-full bg-primary-500" style="width: {{ $project->progress }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 shrink-0">{{ $project->progress }}%</span>
                                </div>

                                <div class="mt-3 flex items-center justify-between border-t border-gray-50 dark:border-gray-700 pt-3">
                                    <div class="flex -space-x-2">
                                        @foreach ($project->assignedUsers->take(3) as $asignado)
                                            <div
                                                wire:key="tablero-admin-avatar-{{ $project->id }}-{{ $asignado->id }}"
                                                class="h-6 w-6 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 ring-2 ring-white dark:ring-gray-800 flex items-center justify-center text-[10px] font-bold"
                                                title="{{ $asignado->name }}"
                                            >
                                                {{ Illuminate\Support\Str::of($asignado->name)->substr(0, 1)->upper() }}
                                            </div>
                                        @endforeach
                                        @if ($project->assignedUsers->isEmpty())
                                            <span class="text-xs italic text-gray-400">Sin asignar</span>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="abrirTarjeta({{ $project->id }})" class="shrink-0 rounded-full p-1.5 text-gray-400 hover:bg-gray-50 hover:text-primary-500 dark:hover:bg-gray-700/50" aria-label="Ver detalle de la tarjeta">
                                        <x-icon name="info" class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="px-2 py-6 text-center text-xs text-gray-400 dark:text-gray-500">
                                Sin proyectos aquí.
                            </p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if ($showTarjetaModal)
        <livewire:tablero.tarjeta-modal
            :project-id="$tarjetaProjectId"
            :key="'tarjeta-admin-modal-'.$tarjetaProjectId.'-'.$tarjetaModalNonce"
        />
    @endif
</div>
