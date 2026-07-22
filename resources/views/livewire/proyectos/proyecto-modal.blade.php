{{--
    Modal Livewire anidado (hijo de App\Livewire\Proyectos\Index o
    App\Livewire\Proyectos\Ficha). Sigue el sistema de diseño de los mockups
    "Crear nuevo proyecto.jpg" / "Editar proyecto.jpg".

    ⚠️ Footgun CRÍTICO (ver docblock de App\Livewire\Proyectos\ProyectoModal):
    el bloque @if ($showClienteModal) <livewire:clientes.cliente-modal ... />
    de más abajo DEBE quedar anidado DENTRO del <div class="fixed inset-0 ...">
    que es la raíz que ESTE componente retorna (y por lo tanto el elemento que
    Livewire rastrea con su propio wire:id). Si se moviera fuera de ese <div>
    (como hermano después de su cierre), el morph de Livewire nunca lo
    aplicaría al DOM vivo — el mismo bug, invisible a Livewire::test(...), que
    ya se documentó para Clientes\Index en Fase 4a. Ambos overlays usan
    `fixed inset-0`, así que no importa la profundidad del DOM para que el
    modal de cliente se vea encima: solo importa que su tag <livewire:.../>
    esté dentro del <div> raíz de este componente.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-2xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:ring-1 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                {{ $projectId ? 'Editar proyecto' : 'Crear nuevo proyecto' }}
            </h2>
            <button type="button" wire:click="cerrar" class="text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        <form wire:submit.prevent="guardar" class="mt-6 space-y-5">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre del proyecto</label>
                <input
                    type="text"
                    wire:model="name"
                    placeholder="Nombre del proyecto"
                    class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                >
                @error('name') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cliente</label>
                    <button type="button" wire:click="crearNuevoCliente" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        Crear nuevo cliente
                    </button>
                </div>
                <select wire:model="clientId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Seleccionar cliente existente</option>
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                    @endforeach
                </select>
                @error('clientId') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tablero</label>
                <select wire:model="boardId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @foreach ($tableros as $tablero)
                        <option value="{{ $tablero->id }}">{{ $tablero->name }}</option>
                    @endforeach
                </select>
                @error('boardId') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Responsables asignados</label>
                <div class="mt-1.5 max-h-36 overflow-y-auto rounded-xl border border-gray-200 dark:border-gray-600 p-3 space-y-2">
                    @forelse ($usuarios as $usuario)
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                            <input type="checkbox" wire:model="assignedUserIds" value="{{ $usuario->id }}" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400 dark:border-gray-600 dark:bg-gray-900">
                            {{ $usuario->name }}
                            <span class="text-xs text-gray-400">({{ $usuario->role === 'admin' ? 'Administrador' : 'Empleado' }})</span>
                        </label>
                    @empty
                        <p class="text-xs text-gray-400">No hay usuarios activos disponibles.</p>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-gray-400">Solo los responsables asignados (y el administrador) podrán ver este proyecto.</p>
                @error('assignedUserIds') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Costo estimado</label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500">$</span>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        wire:model="estimatedCost"
                        placeholder="0.00"
                        class="w-full rounded-xl border-gray-200 pl-7 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                </div>
                @error('estimatedCost') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Servicio</label>
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="toggleRenombrarServicios" class="text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                            {{ $mostrarRenombrarServicios ? 'Ocultar nombres' : 'Renombrar servicios' }}
                        </button>
                        <button type="button" wire:click="mostrarNuevoServicio" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                            <x-icon name="plus" class="h-3.5 w-3.5" />
                            Nuevo servicio
                        </button>
                    </div>
                </div>

                @if ($mostrarFormNuevoServicio)
                    <div class="mt-1.5 flex items-center gap-2">
                        <input
                            type="text"
                            wire:model="nuevoServicioNombre"
                            placeholder="Nombre del nuevo servicio"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                        <button type="button" wire:click="crearServicio" class="shrink-0 rounded-full bg-primary-500 px-4 py-2.5 text-xs font-semibold text-white hover:bg-primary-600">
                            Agregar
                        </button>
                    </div>
                    @error('nuevoServicioNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                @endif

                @if ($mostrarRenombrarServicios)
                    <div class="mt-1.5 space-y-1.5 rounded-xl border border-gray-200 dark:border-gray-600 p-3">
                        @foreach ($serviciosModelos as $servicio)
                            <input
                                type="text"
                                wire:key="renombrar-servicio-{{ $servicio->id }}"
                                value="{{ $servicio->name }}"
                                x-on:change="$wire.renombrarServicio({{ $servicio->id }}, $event.target.value)"
                                class="w-full rounded-xl border-gray-200 text-sm font-semibold text-gray-900 focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                            >
                        @endforeach
                    </div>
                @endif

                <select wire:model="service" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Selecciona un servicio</option>
                    @foreach ($servicios as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('service') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/40">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de pedido</label>
                    <input
                        type="date"
                        wire:model="orderDate"
                        class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    @error('orderDate') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Entrega estimada</label>
                    <input
                        type="date"
                        wire:model="dueDate"
                        class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    @error('dueDate') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Descripción del proyecto</label>
                <textarea
                    wire:model="description"
                    rows="3"
                    placeholder="Define el alcance, materiales y visión editorial del proyecto..."
                    class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                ></textarea>
                @error('description') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            @if (! $projectId)
                {{--
                    Hitos iniciales: solo al CREAR. Al editar, el checklist de
                    hitos ya existente se administra en la ficha del proyecto
                    (App\Livewire\Proyectos\Ficha), no aquí.
                --}}
                <div>
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Hitos iniciales (opcional)</label>
                        <button type="button" wire:click="agregarHitoRow" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                            <x-icon name="plus" class="h-3.5 w-3.5" />
                            Agregar hito
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-gray-400">Ej. Boceto inicial, Revisión con cliente, Entrega final...</p>

                    <div class="mt-2 space-y-2">
                        @foreach ($milestones as $index => $hito)
                            <div wire:key="hito-row-{{ $index }}" class="flex items-center gap-2">
                                <input
                                    type="text"
                                    wire:model="milestones.{{ $index }}.title"
                                    placeholder="Nombre del hito"
                                    class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                >
                                @if (count($milestones) > 1)
                                    <button type="button" wire:click="quitarHitoRow({{ $index }})" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Quitar hito">
                                        <x-icon name="x" class="h-4 w-4" />
                                    </button>
                                @endif
                            </div>
                            @error("milestones.{$index}.title") <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <p class="flex-1 min-w-[12rem] text-xs italic text-gray-400">Al crear este proyecto, se notificará automáticamente al equipo asignado.</p>
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" wire:click="cerrar" class="whitespace-nowrap rounded-full px-5 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700">
                        Cancelar
                    </button>
                    <button type="submit" class="inline-flex items-center gap-2 whitespace-nowrap rounded-full bg-primary-500 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        {{ $projectId ? 'Actualizar proyecto' : 'Crear proyecto' }}
                        <x-icon name="{{ $projectId ? 'refresh' : 'arrow-right' }}" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </form>
    </div>

    @if ($showClienteModal)
        <livewire:clientes.cliente-modal :key="'cliente-modal-en-proyecto-'.$clienteModalNonce" />
    @endif
</div>
