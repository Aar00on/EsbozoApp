{{--
    Modal Livewire anidado (hijo de App\Livewire\Clientes\Index). Fondo
    desenfocado (backdrop-blur) y cierre con X, según el sistema de diseño
    del brief Fase 4a / mockups "Crear nuevo cliente.jpg" y "Editar
    cliente.jpg".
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
                {{ $clientId ? 'Editar cliente' : 'Crear nuevo cliente' }}
            </h2>
            <button type="button" wire:click="cerrar" class="text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        <form wire:submit.prevent="guardar" class="mt-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre completo</label>
                    <input
                        type="text"
                        wire:model="name"
                        placeholder="Pablo Pérez"
                        class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    @error('name') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Correo electrónico</label>
                    <input
                        type="email"
                        wire:model="email"
                        placeholder="cliente@tucorreo.com"
                        class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    @error('email') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Teléfono</label>
                    <input
                        type="text"
                        wire:model="phone"
                        placeholder="+00 000 000 0000"
                        class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    @error('phone') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">País</label>
                    <select wire:model.live="country" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="">Seleccione país</option>
                        @foreach ($countries as $countryOption)
                            <option value="{{ $countryOption }}">{{ $countryOption }}</option>
                        @endforeach
                        <option value="{{ \App\Livewire\Clientes\ClienteModal::COUNTRY_NUEVO }}">+ Agregar nuevo país</option>
                    </select>
                    @error('country') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                    @if ($country === \App\Livewire\Clientes\ClienteModal::COUNTRY_NUEVO)
                        <input
                            type="text"
                            wire:model="countryNuevoNombre"
                            placeholder="Escribe el nombre del país"
                            class="mt-2 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                    @endif
                </div>

                @if ($clientId)
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado del cliente</label>
                        <select wire:model="estado" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-400">"Con Deuda" no es seleccionable: lo asigna el sistema automáticamente.</p>
                        @error('estado') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipo de cliente</label>
                    <select wire:model="type" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="corporativo">Corporativo</option>
                        <option value="particular">Particular</option>
                        <option value="otro">Otro</option>
                    </select>
                    @error('type') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center justify-between rounded-2xl border border-gray-100 px-4 py-3 dark:border-gray-700">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Cliente VIP</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Márcalo si este cliente tiene prioridad o beneficios especiales.</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" wire:model="isVip" class="peer sr-only">
                    <div class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-primary-500 dark:bg-gray-700"></div>
                    <div class="absolute left-1 h-4 w-4 rounded-full bg-white transition peer-checked:translate-x-5"></div>
                </label>
            </div>

            @if ($clientId)
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Historial de proyectos (últimos 3)</label>
                    <div class="mt-1.5 divide-y divide-gray-50 dark:divide-gray-700 rounded-xl border border-gray-100 dark:border-gray-700">
                        @forelse ($ultimosProyectos as $proyecto)
                            <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $proyecto->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $proyecto->order_date->format('d M Y') }}</p>
                                </div>
                                <x-badge :status="$proyecto->status" />
                            </div>
                        @empty
                            <p class="px-4 py-4 text-center text-xs text-gray-400">Este cliente aún no tiene proyectos.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Notas</label>
                <textarea
                    wire:model="notes"
                    rows="3"
                    placeholder="Notas adicionales sobre el perfil del cliente, requerimientos específicos o historial..."
                    class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                ></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" wire:click="cerrar" class="rounded-full px-5 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700">
                    Cancelar
                </button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-primary-500 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                    {{ $clientId ? 'Actualizar cliente' : 'Crear nuevo cliente' }}
                    <x-icon name="{{ $clientId ? 'refresh' : 'user-plus' }}" class="h-4 w-4" />
                </button>
            </div>
        </form>
    </div>
</div>
