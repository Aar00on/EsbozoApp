{{--
    Modal Livewire anidado (hijo de App\Livewire\Tablero\Index o del tablero
    macro del admin) — crear/editar una tarjeta suelta (sin proyecto). Mismo
    footgun de siempre: quien abre este componente debe tenerlo DENTRO de su
    propio <div> raíz.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-lg rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-start justify-between gap-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $cardId ? 'Editar tarjeta' : 'Nueva tarjeta' }}</h2>
            <button type="button" wire:click="cerrar" class="shrink-0 text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        <form wire:submit="guardar" class="mt-6 space-y-4 max-h-[70vh] overflow-y-auto pr-1">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Título</label>
                <input type="text" wire:model="title" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Columna</label>
                <select wire:model="boardColumnId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Elige una columna</option>
                    @foreach ($this->columnasDisponibles() as $columna)
                        <option value="{{ $columna->id }}">{{ $columna->name }}</option>
                    @endforeach
                </select>
                @error('boardColumnId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Descripción</label>
                <textarea wire:model="description" rows="3" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha límite</label>
                    <input type="date" wire:model="dueDate" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cliente (opcional)</label>
                    <select wire:model="clienteId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="">Sin cliente</option>
                        @foreach ($this->clientesDisponibles() as $cliente)
                            <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if (auth()->user()->role === 'admin')
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Responsables</label>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        @foreach ($this->usuariosDisponibles() as $usuario)
                            <label wire:key="tarjeta-suelta-usuario-{{ $usuario->id }}" class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 dark:border-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 cursor-pointer has-[:checked]:border-primary-400 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-600 dark:has-[:checked]:bg-primary-500/15 dark:has-[:checked]:text-primary-300">
                                <input type="checkbox" wire:model="selectedUserIds" value="{{ $usuario->id }}" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                                {{ $usuario->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Etiquetas (máximo 3)</label>
                <div class="mt-1.5 flex flex-wrap gap-2">
                    @foreach ($this->etiquetasDisponibles() as $etiqueta)
                        <label wire:key="tarjeta-suelta-etiqueta-{{ $etiqueta->id }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold cursor-pointer {{ $etiqueta->chipClasses() }}" style="{{ $etiqueta->chipStyle() }}">
                            <input type="checkbox" wire:model="selectedLabelIds" value="{{ $etiqueta->id }}" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                            {{ $etiqueta->name }}
                        </label>
                    @endforeach
                    @if ($this->etiquetasDisponibles()->isEmpty())
                        <span class="text-xs text-gray-400">Sin etiquetas creadas todavía.</span>
                    @endif
                </div>
                @error('selectedLabelIds') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="button" wire:click="cerrar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                    Guardar tarjeta
                </button>
            </div>
        </form>
    </div>
</div>
