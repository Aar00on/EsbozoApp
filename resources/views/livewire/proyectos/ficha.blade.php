{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Fase 3). El layout se aplica vía #[Layout('layouts.app')] en
    App\Livewire\Proyectos\Ficha.

    ⚠️ Mismo footgun crítico que resources/views/livewire/proyectos/index.blade.php:
    el ícono de lápiz que abre ProyectoModal (que a su vez puede anidar
    ClienteModal) vive dentro del <div> raíz de abajo. El checklist de hitos
    (checkbox, añadir, eliminar) también es reactivo y por lo tanto vive aquí,
    nunca en una <x-slot>.
--}}
<x-slot name="title">Información del proyecto</x-slot>
<x-slot name="subtitle">Bienvenido de nuevo, información del proyecto.</x-slot>

{{--
    El mockup ("Mitos y caracteristicas de un proyecto.png") muestra el mismo
    buscador del header que el Dashboard (contenido estático, sin
    wire:model — igual que en Dashboard, seguro dentro de una <x-slot>).
    Los botones "Añadir Nuevo cliente"/"Añadir Nuevo proyecto" del mockup NO
    se reproducen aquí: abrirlos requeriría nueva funcionalidad en
    App\Livewire\Proyectos\Ficha (no la tiene hoy) — ver pregunta en el
    reporte de fidelidad en vez de inventarla.
--}}
<x-slot name="search">
    <form action="{{ route('proyectos.index') }}" method="GET" class="relative">
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
        <input
            type="search"
            name="q"
            placeholder="Buscar proyectos..."
            class="w-52 sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
        >
    </form>
</x-slot>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('proyectos.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
            Volver a proyectos
        </a>
    </div>

    @if ($flashMessage)
        <div
            x-data
            x-init="setTimeout(() => $wire.set('flashMessage', null), 4000)"
            class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $flashMessage }}
        </div>
    @endif

    <div>
        <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Información general</h2>

        <div class="mt-3 rounded-3xl bg-white p-8 shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <div class="flex items-start justify-between gap-4">
                <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $project->name }}</h3>
                <button type="button" wire:click="editar" class="shrink-0 rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Editar proyecto">
                    <x-icon name="pencil" class="h-5 w-5" />
                </button>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Cliente</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $project->client->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Servicio</p>
                    <p class="mt-1 font-semibold text-primary-500 dark:text-primary-400">{{ $project->service_label }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Costo proyecto</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">${{ number_format((float) $project->estimated_cost, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Responsables asignados</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">
                        @if ($project->assignedUsers->isEmpty())
                            <span class="italic text-gray-400 font-normal">Sin asignar</span>
                        @else
                            {{ $project->assignedUsers->pluck('name')->join(', ') }}
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Fecha pedido</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $project->order_date->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Entrega estimada</p>
                    <div class="mt-1 flex items-center gap-2">
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $project->due_date->format('d M Y') }}</p>
                        @if ($project->status === 'Atrasado')
                            <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600 dark:bg-red-500/15 dark:text-red-300">Atrasado</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">A tiempo</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Descripción</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $project->description }}</p>
            </div>
        </div>
    </div>

    <div>
        <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Hitos del proyecto</h2>

        <div class="mt-3 rounded-3xl bg-white p-8 shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">Checklist del proyecto</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Checklist de hitos y entregables del proyecto.</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $project->progress }}%</p>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Progreso total</p>
                </div>
            </div>

            <div class="mt-4 h-2 w-full rounded-full bg-gray-100 dark:bg-gray-700">
                {{-- Fill oscuro/negro, no rojo: color muestreado del mockup (deviation conocida #1) --}}
                <div class="h-2 rounded-full bg-gray-900 transition-all dark:bg-gray-100" style="width: {{ $project->progress }}%"></div>
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-1">
                <div class="space-y-1">
                    @foreach ($milestonesColumnaUno as $milestone)
                        <div wire:key="milestone-{{ $milestone->id }}" class="flex items-center justify-between gap-3 py-2 border-b border-gray-50 last:border-0 dark:border-gray-700">
                            <label class="flex items-center gap-3 cursor-pointer flex-1 min-w-0">
                                <input
                                    type="checkbox"
                                    wire:click="toggleMilestone({{ $milestone->id }})"
                                    @checked($milestone->is_completed)
                                    class="h-4 w-4 rounded border-gray-300 text-red-500 focus:ring-red-400 dark:border-gray-600 dark:bg-gray-900 dark:focus:ring-offset-gray-800"
                                >
                                <span class="truncate text-sm {{ $milestone->is_completed ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400' }}">{{ $milestone->title }}</span>
                            </label>
                            <button type="button" wire:click="confirmarEliminarHito({{ $milestone->id }})" class="shrink-0 rounded-lg p-1 text-gray-300 hover:bg-red-50 hover:text-red-600 dark:text-gray-600 dark:hover:bg-red-500/15 dark:hover:text-red-400" aria-label="Eliminar hito">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
                <div class="space-y-1">
                    @foreach ($milestonesColumnaDos as $milestone)
                        <div wire:key="milestone-{{ $milestone->id }}" class="flex items-center justify-between gap-3 py-2 border-b border-gray-50 last:border-0 dark:border-gray-700">
                            <label class="flex items-center gap-3 cursor-pointer flex-1 min-w-0">
                                <input
                                    type="checkbox"
                                    wire:click="toggleMilestone({{ $milestone->id }})"
                                    @checked($milestone->is_completed)
                                    class="h-4 w-4 rounded border-gray-300 text-red-500 focus:ring-red-400 dark:border-gray-600 dark:bg-gray-900 dark:focus:ring-offset-gray-800"
                                >
                                <span class="truncate text-sm {{ $milestone->is_completed ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400' }}">{{ $milestone->title }}</span>
                            </label>
                            <button type="button" wire:click="confirmarEliminarHito({{ $milestone->id }})" class="shrink-0 rounded-lg p-1 text-gray-300 hover:bg-red-50 hover:text-red-600 dark:text-gray-600 dark:hover:bg-red-500/15 dark:hover:text-red-400" aria-label="Eliminar hito">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            <form wire:submit.prevent="agregarHito" class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <input
                    type="text"
                    wire:model="newMilestoneTitle"
                    placeholder="Nuevo hito del proyecto..."
                    class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                >
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full border border-primary-500 px-5 py-2.5 text-sm font-semibold text-primary-500 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-500/10">
                    <x-icon name="plus" class="h-4 w-4" />
                    Añadir Hito
                </button>
            </form>
            @error('newMilestoneTitle') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
        </div>
    </div>

    {{--
        Modal de editar proyecto (ProyectoModal), anidado DENTRO del único
        <div> raíz que esta vista retorna — ver el comentario del
        encabezado de este archivo y el footgun del brief.
    --}}
    @if ($showFormModal)
        <livewire:proyectos.proyecto-modal
            :project-id="$project->id"
            :key="'proyecto-modal-ficha-'.$project->id.'-'.$formNonce"
        />
    @endif

    @if ($confirmingMilestoneDeleteId)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarHito()"
            wire:key="delete-milestone-modal-{{ $confirmingMilestoneDeleteId }}"
            wire:click.self="cancelarEliminarHito"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Estás seguro de eliminar este contenido?</h2>
                    <button type="button" wire:click="cancelarEliminarHito" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Al eliminar este contenido se borrará todo registro de esta información en la app.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminarHito" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:text-primary-400 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminarHito" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar contenido
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
