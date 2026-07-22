{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/facturas/index.blade.php). El layout se aplica
    vía #[Layout('layouts.app')] en App\Livewire\Tablero\Index.

    Drag & drop vía SortableJS (window.Sortable, registrado en
    resources/js/app.js) inicializado con x-init por cada columna — todas
    comparten el mismo `group` (el id del dueño del tablero) para que las
    tarjetas puedan moverse entre columnas. El `onEnd` llama a
    `$wire.moverColumna(...)`, que es la única fuente de verdad de a qué
    columna quedó la tarjeta (si Livewire rechaza el movimiento, el próximo
    render revierte el DOM a la posición real).
--}}
<x-slot name="title">Mi tablero</x-slot>
<x-slot name="subtitle">Arrastra las tarjetas para actualizar el estado de tus proyectos</x-slot>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                <x-icon name="compass" class="h-5 w-5" />
            </span>
            <div>
                <p class="font-bold text-gray-900 dark:text-gray-100">
                    {{ $boardOwner->id === auth()->id() ? 'Tu tablero' : "Tablero de {$boardOwner->name}" }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ collect($columnas)->flatten()->count() }} {{ Str::plural('proyecto', collect($columnas)->flatten()->count()) }} asignado{{ collect($columnas)->flatten()->count() === 1 ? '' : 's' }}
                </p>
            </div>
        </div>

        @if ($usuarios)
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Viendo el tablero de</label>
                <select
                    onchange="window.location = this.value"
                    class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                >
                    @foreach ($usuarios as $usuario)
                        <option value="{{ route('tablero.index', $usuario) }}" @selected($usuario->id === $boardOwner->id)>
                            {{ $usuario->name }}{{ $usuario->id === auth()->id() ? ' (tú)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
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
                                group: 'tablero-{{ $boardOwner->id }}',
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
                                wire:key="tablero-card-{{ $project->id }}"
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

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $project->client->name }}</p>

                                @if ($project->labels->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($project->labels as $label)
                                            <span wire:key="tablero-label-{{ $project->id }}-{{ $label->id }}" class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $label->color_classes }}">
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
                                                wire:key="tablero-avatar-{{ $project->id }}-{{ $asignado->id }}"
                                                class="h-6 w-6 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 ring-2 ring-white dark:ring-gray-800 flex items-center justify-center text-[10px] font-bold"
                                                title="{{ $asignado->name }}"
                                            >
                                                {{ Illuminate\Support\Str::of($asignado->name)->substr(0, 1)->upper() }}
                                            </div>
                                        @endforeach
                                        @if ($project->assignedUsers->count() > 3)
                                            <div class="h-6 w-6 shrink-0 rounded-full bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 ring-2 ring-white dark:ring-gray-800 flex items-center justify-center text-[10px] font-bold">
                                                +{{ $project->assignedUsers->count() - 3 }}
                                            </div>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="abrirTarjeta({{ $project->id }})" class="shrink-0 rounded-full p-1.5 text-gray-400 hover:bg-gray-50 hover:text-primary-500 dark:hover:bg-gray-700/50" aria-label="Ver detalle de la tarjeta">
                                        <x-icon name="info" class="h-4 w-4" />
                                    </button>
                                    @if ($project->due_date)
                                        <span class="flex items-center gap-1 text-xs {{ $isOverdue ? 'text-red-500 font-semibold' : 'text-gray-400 dark:text-gray-500' }}">
                                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                                            {{ $project->due_date->format('d M') }}
                                        </span>
                                    @endif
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
            :key="'tarjeta-modal-'.$tarjetaProjectId.'-'.$tarjetaModalNonce"
        />
    @endif
</div>
