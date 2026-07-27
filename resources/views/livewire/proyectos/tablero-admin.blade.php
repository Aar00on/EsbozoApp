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
                                wire:click="abrirTarjeta({{ $project->id }})"
                                data-project-id="{{ $project->id }}"
                                class="group cursor-grab active:cursor-grabbing rounded-xl bg-white dark:bg-gray-800 dark:ring-1 dark:ring-white/10 p-4 shadow-sm hover:shadow-md transition-shadow"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('proyectos.show', $project) }}" onclick="event.stopPropagation()" class="font-semibold text-sm text-gray-900 dark:text-gray-100 group-hover:text-primary-500 transition-colors">
                                        {{ $project->name }}
                                    </a>
                                    <div class="flex shrink-0 items-center gap-1">
                                        @if ($isOverdue)
                                            <x-badge status="Atrasado" />
                                        @endif
                                        <button
                                            type="button"
                                            wire:click.stop="marcarFacturable('proyecto', {{ $project->id }})"
                                            wire:confirm="¿Agregar \"{{ $project->name }}\" a la factura borrador de {{ $project->client->name }} de este mes?"
                                            class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-violet-500 dark:text-gray-600 dark:hover:text-violet-400 transition"
                                            aria-label="Marcar como facturable"
                                            title="Facturable"
                                        >
                                            <x-icon name="wallet" class="h-3.5 w-3.5" />
                                        </button>
                                        @if ($project->completed_at)
                                            <button
                                                type="button"
                                                wire:click.stop="archivarTarjeta('proyecto', {{ $project->id }})"
                                                class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-primary-500 dark:text-gray-600 dark:hover:text-primary-400 transition"
                                                aria-label="Archivar tarjeta"
                                                title="Archivar"
                                            >
                                                <x-icon name="archive" class="h-3.5 w-3.5" />
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click.stop="confirmarEliminarTarjeta('proyecto', {{ $project->id }})"
                                            class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-red-500 dark:text-gray-600 dark:hover:text-red-400 transition"
                                            aria-label="Eliminar tarjeta"
                                        >
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $project->client->name }} &middot; {{ $project->board?->name }}</p>

                                @if ($project->labels->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($project->labels as $label)
                                            <span wire:key="tablero-admin-label-{{ $project->id }}-{{ $label->id }}" class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $label->chipClasses() }}" style="{{ $label->chipStyle() }}">
                                                {{ $label->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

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

            {{--
                Columnas EXTRA, 100% personalizadas — gestión completa
                (crear/renombrar/color/columna de cierre/eliminar) vive aquí,
                en el tablero macro del admin; el tablero personal
                (resources/views/livewire/tablero/index.blade.php) solo las
                lista/arrastra y crea/edita/elimina tarjetas sueltas.
            --}}
            @foreach ($boardColumnas as $boardColumna)
                @php $extraMeta = $boardColumna->meta(); @endphp
                <div class="w-80 shrink-0">
                    <div class="flex items-center justify-between px-1 pb-2 gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $extraMeta['dot'] }}"></span>
                            <input
                                type="text"
                                value="{{ $boardColumna->name }}"
                                x-on:change="$wire.renombrarColumna({{ $boardColumna->id }}, $event.target.value)"
                                class="w-full min-w-0 rounded-lg border-0 bg-transparent px-1 text-sm font-bold {{ $extraMeta['header'] }} focus:ring-1 focus:ring-primary-400"
                            >
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $boardColumna->cards->count() }}</span>
                            <button type="button" wire:click="crearTarjetaSuelta({{ $boardColumna->id }})" class="text-gray-400 hover:text-primary-500 dark:hover:text-primary-400" aria-label="Agregar tarjeta">
                                <x-icon name="plus" class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                wire:click="eliminarColumna({{ $boardColumna->id }})"
                                wire:confirm="¿Eliminar la columna \"{{ $boardColumna->name }}\"? Sus tarjetas también se eliminarán."
                                class="text-gray-400 hover:text-red-500 dark:hover:text-red-400"
                                aria-label="Eliminar columna"
                            >
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 px-1 pb-3">
                        @foreach (\App\Models\BoardColumn::colorOptions() as $key => $opcion)
                            <button
                                type="button"
                                wire:click="cambiarColorColumna({{ $boardColumna->id }}, '{{ $key }}')"
                                class="h-4 w-4 rounded-full {{ $opcion['dot'] }} {{ $boardColumna->color === $key ? 'ring-2 ring-offset-1 ring-gray-400 dark:ring-offset-gray-900' : '' }}"
                                aria-label="{{ $opcion['label'] }}"
                                title="{{ $opcion['label'] }}"
                            ></button>
                        @endforeach
                        {{-- Color libre (brief: "paleta rgb") — manda sobre el swatch elegido arriba mientras esté presente. --}}
                        <input
                            type="color"
                            value="{{ $boardColumna->hex_color ?? '#94a3b8' }}"
                            x-on:change="$wire.cambiarColorHexColumna({{ $boardColumna->id }}, $event.target.value)"
                            title="Color libre"
                            class="h-4 w-4 rounded-full border-0 bg-transparent p-0 {{ $boardColumna->hex_color ? 'ring-2 ring-offset-1 ring-gray-400 dark:ring-offset-gray-900' : '' }}"
                        >
                        <button
                            type="button"
                            wire:click="toggleColumnaDeCierre({{ $boardColumna->id }})"
                            class="ml-1 inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $boardColumna->is_closing_column ? 'border-emerald-300 bg-emerald-50 text-emerald-600 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-gray-200 text-gray-400 dark:border-gray-700 dark:text-gray-500' }}"
                            title="Marcar como columna de cierre (cuenta para la Meta Semanal)"
                        >
                            <x-icon name="check" class="h-3 w-3" />
                            De cierre
                        </button>
                    </div>

                    <div
                        x-data
                        x-init="
                            new Sortable($el, {
                                group: 'tablero-admin-extra',
                                animation: 150,
                                ghostClass: 'opacity-40',
                                dragClass: 'rotate-1',
                                onEnd: (evt) => {
                                    const cardId = evt.item.dataset.cardId;
                                    const destino = evt.to.dataset.boardColumnId;
                                    $wire.moverTarjetaSuelta(parseInt(cardId), parseInt(destino));
                                },
                            })
                        "
                        data-board-column-id="{{ $boardColumna->id }}"
                        class="min-h-[160px] space-y-3 rounded-2xl border-t-4 {{ $extraMeta['border'] }} bg-gray-50 dark:bg-gray-900/40 p-3"
                    >
                        @forelse ($boardColumna->cards as $card)
                            <div
                                wire:key="tablero-admin-card-suelta-{{ $card->id }}"
                                wire:click="editarTarjetaSuelta({{ $card->id }})"
                                data-card-id="{{ $card->id }}"
                                class="group cursor-grab active:cursor-grabbing rounded-xl bg-white dark:bg-gray-800 dark:ring-1 dark:ring-white/10 p-4 shadow-sm hover:shadow-md transition-shadow"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-semibold text-sm text-gray-900 dark:text-gray-100">{{ $card->title }}</p>
                                    <div class="flex shrink-0 items-center gap-1">
                                        @if ($card->client)
                                            <button
                                                type="button"
                                                wire:click.stop="marcarFacturable('card', {{ $card->id }})"
                                                wire:confirm="¿Agregar \"{{ $card->title }}\" a la factura borrador de {{ $card->client->name }} de este mes?"
                                                class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-violet-500 dark:text-gray-600 dark:hover:text-violet-400 transition"
                                                aria-label="Marcar como facturable"
                                                title="Facturable"
                                            >
                                                <x-icon name="wallet" class="h-3.5 w-3.5" />
                                            </button>
                                        @endif
                                        @if ($card->completed_at)
                                            <button
                                                type="button"
                                                wire:click.stop="archivarTarjeta('card', {{ $card->id }})"
                                                class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-primary-500 dark:text-gray-600 dark:hover:text-primary-400 transition"
                                                aria-label="Archivar tarjeta"
                                                title="Archivar"
                                            >
                                                <x-icon name="archive" class="h-3.5 w-3.5" />
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click.stop="confirmarEliminarTarjeta('card', {{ $card->id }})"
                                            class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-red-500 dark:text-gray-600 dark:hover:text-red-400 transition"
                                            aria-label="Eliminar tarjeta"
                                        >
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>

                                @if ($card->client)
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $card->client->name }}</p>
                                @endif

                                @if ($card->labels->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($card->labels as $label)
                                            <span wire:key="tablero-admin-card-suelta-label-{{ $card->id }}-{{ $label->id }}" class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $label->chipClasses() }}" style="{{ $label->chipStyle() }}">
                                                {{ $label->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mt-3 flex items-center justify-between border-t border-gray-50 dark:border-gray-700 pt-3">
                                    <div class="flex -space-x-2">
                                        @foreach ($card->assignedUsers->take(3) as $asignado)
                                            <div
                                                wire:key="tablero-admin-card-suelta-avatar-{{ $card->id }}-{{ $asignado->id }}"
                                                class="h-6 w-6 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 ring-2 ring-white dark:ring-gray-800 flex items-center justify-center text-[10px] font-bold"
                                                title="{{ $asignado->name }}"
                                            >
                                                {{ Illuminate\Support\Str::of($asignado->name)->substr(0, 1)->upper() }}
                                            </div>
                                        @endforeach
                                        @if ($card->assignedUsers->isEmpty())
                                            <span class="text-xs italic text-gray-400">Sin asignar</span>
                                        @endif
                                    </div>
                                    @if ($card->due_date)
                                        <span class="flex items-center gap-1 text-xs text-gray-400 dark:text-gray-500">
                                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                                            {{ $card->due_date->format('d M') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="px-2 py-6 text-center text-xs text-gray-400 dark:text-gray-500">
                                Sin tarjetas aquí.
                            </p>
                        @endforelse
                    </div>
                </div>
            @endforeach

            {{-- Agregar columna nueva --}}
            <div class="w-80 shrink-0">
                @if ($showColumnaForm)
                    <form wire:submit.prevent="crearColumna" class="rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 p-3 space-y-2">
                        <input type="text" wire:model="nuevaColumnaNombre" placeholder="Nombre de la columna" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                        @error('nuevaColumnaNombre') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        <div class="flex items-center gap-2">
                            <select wire:model="nuevaColumnaColor" class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                @foreach (\App\Models\BoardColumn::colorOptions() as $key => $opcion)
                                    <option value="{{ $key }}">{{ $opcion['label'] }}</option>
                                @endforeach
                            </select>
                            <input type="color" wire:model="nuevaColumnaHex" title="Color libre (opcional)" class="h-8 w-8 shrink-0 rounded-lg border border-gray-200 dark:border-gray-600 bg-transparent p-0.5">
                        </div>
                        @error('nuevaColumnaHex') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="$set('showColumnaForm', false)" class="flex-1 rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-2 text-xs font-semibold text-gray-600 dark:text-gray-300">Cancelar</button>
                            <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1 rounded-full bg-primary-500 px-3 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                Crear
                            </button>
                        </div>
                    </form>
                @else
                    <button
                        type="button"
                        wire:click="$set('showColumnaForm', true)"
                        class="flex h-24 w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-sm font-semibold text-gray-400 hover:border-primary-300 hover:text-primary-500 dark:hover:border-primary-500 dark:hover:text-primary-400"
                    >
                        <x-icon name="plus" class="h-4 w-4" />
                        Agregar columna
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if ($showTarjetaModal)
        <livewire:tablero.tarjeta-modal
            :project-id="$tarjetaProjectId"
            :key="'tarjeta-admin-modal-'.$tarjetaProjectId.'-'.$tarjetaModalNonce"
        />
    @endif

    @if ($showCardModal)
        <livewire:tablero.tarjeta-suelta-modal
            :card-id="$editingCardId"
            :board-column-id="$preselectedBoardColumnId"
            :key="'card-suelta-admin-modal-'.($editingCardId ?? 'new-'.$cardModalNonce)"
        />
    @endif

    @if ($showDeleteTarjetaModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarTarjeta()"
            wire:key="delete-tarjeta-admin-modal-{{ $deletingTarjetaTipo }}-{{ $deletingTarjetaId }}"
            wire:click.self="cancelarEliminarTarjeta"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Eliminar esta tarjeta?</h2>
                    <button type="button" wire:click="cancelarEliminarTarjeta" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    @if ($deletingTarjetaTipo === 'proyecto')
                        Esto elimina el proyecto completo (y todo lo asociado a él), no solo la tarjeta del tablero.
                    @else
                        Esta acción no se puede deshacer.
                    @endif
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminarTarjeta" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminarTarjeta" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar tarjeta
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
