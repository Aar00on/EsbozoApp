{{--
    Modal Livewire anidado (hijo de App\Livewire\Tablero\Index) —
    crear/editar una tarjeta, admin-only. Mismo footgun de siempre: quien
    abre este componente debe tenerlo DENTRO de su propio <div> raíz.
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

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Responsables</label>
                <div class="mt-1.5 flex flex-wrap gap-2">
                    @foreach ($this->usuariosDisponibles() as $usuario)
                        <label wire:key="tarjeta-usuario-{{ $usuario->id }}" class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 dark:border-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 cursor-pointer has-[:checked]:border-primary-400 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-600 dark:has-[:checked]:bg-primary-500/15 dark:has-[:checked]:text-primary-300">
                            <input type="checkbox" wire:model="selectedUserIds" value="{{ $usuario->id }}" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                            {{ $usuario->name }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div wire:key="etiquetas-section">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Etiquetas (máximo 3)</label>
                    <button type="button" wire:click="toggleFormEtiqueta" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        {{ $mostrarFormEtiqueta ? 'Ocultar' : 'Agregar / editar' }}
                    </button>
                </div>

                <div class="mt-1.5 flex flex-wrap gap-2">
                    @foreach ($this->etiquetasDisponibles() as $etiqueta)
                        <span wire:key="tarjeta-etiqueta-{{ $etiqueta->id }}" class="inline-flex items-center gap-1.5 rounded-full pl-3 pr-1.5 py-1 text-xs font-semibold {{ $etiqueta->chipClasses() }}" style="{{ $etiqueta->chipStyle() }}">
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" wire:model="selectedLabelIds" value="{{ $etiqueta->id }}" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                                {{ $etiqueta->name }}
                            </label>
                            <button type="button" wire:click="editarEtiqueta({{ $etiqueta->id }})" class="opacity-60 hover:opacity-100" aria-label="Editar etiqueta">
                                <x-icon name="pencil" class="h-3 w-3" />
                            </button>
                            <button type="button" wire:click="eliminarEtiqueta({{ $etiqueta->id }})" wire:confirm="¿Eliminar la etiqueta \"{{ $etiqueta->name }}\"? Se quitará de cualquier tarjeta o proyecto que la use." class="opacity-60 hover:opacity-100" aria-label="Eliminar etiqueta">
                                <x-icon name="x" class="h-3 w-3" />
                            </button>
                        </span>
                    @endforeach
                    @if ($this->etiquetasDisponibles()->isEmpty())
                        <span class="text-xs text-gray-400">Sin etiquetas creadas todavía.</span>
                    @endif
                </div>
                @error('selectedLabelIds') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror

                @if ($mostrarFormEtiqueta)
                    <div class="mt-3 rounded-xl border border-gray-100 dark:border-gray-700 p-3 space-y-2">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $editingLabelId ? 'Editando etiqueta' : 'Nueva etiqueta' }}</p>
                        <div class="flex items-center gap-2">
                            <input type="text" wire:model="etiquetaNombre" placeholder="Nombre de la etiqueta" class="flex-1 rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                            <select wire:model="etiquetaColor" class="rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                @foreach (\App\Models\Label::colorOptions() as $classes => $label)
                                    <option value="{{ $classes }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="color" wire:model="etiquetaHex" title="Color libre (opcional)" class="h-8 w-8 shrink-0 rounded-lg border border-gray-200 dark:border-gray-600 bg-transparent p-0.5">
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="toggleFormEtiqueta" class="rounded-lg bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300">Cancelar</button>
                            <button type="button" wire:click="guardarEtiqueta" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">{{ $editingLabelId ? 'Guardar cambios' : 'Crear' }}</button>
                        </div>
                        @error('etiquetaNombre') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('etiquetaHex') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            @if ($cardId)
                {{-- Adjuntos --}}
                <div wire:key="adjuntos-section">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Adjuntos</label>
                    <div class="mt-2 space-y-1.5">
                        @forelse ($attachments as $adjunto)
                            <div wire:key="card-attachment-{{ $adjunto->id }}" class="flex items-center gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                                <a href="{{ route('tablero.adjuntos.ver', $adjunto) }}" target="_blank" class="flex flex-1 min-w-0 items-center gap-2 truncate text-primary-500 hover:text-primary-600 dark:text-primary-400">
                                    @if ($adjunto->esImagen())
                                        <img src="{{ route('tablero.adjuntos.ver', $adjunto) }}" alt="{{ $adjunto->original_name }}" class="h-8 w-8 shrink-0 rounded object-cover">
                                    @else
                                        <x-icon name="document" class="h-4 w-4 shrink-0" />
                                    @endif
                                    <span class="truncate">{{ $adjunto->original_name }}</span>
                                </a>
                                <a href="{{ route('tablero.adjuntos.descargar', $adjunto) }}" class="shrink-0 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Descargar archivo">
                                    <x-icon name="download" class="h-4 w-4" />
                                </a>
                                <button type="button" wire:click="eliminarArchivo({{ $adjunto->id }})" wire:confirm="¿Eliminar este archivo?" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar archivo">
                                    <x-icon name="trash" class="h-4 w-4" />
                                </button>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">Sin archivos adjuntos.</p>
                        @endforelse
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="file" wire:model="nuevoArchivo" class="flex-1 text-xs text-gray-600 dark:text-gray-300">
                        <button type="button" wire:click="subirArchivo" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Subir</button>
                    </div>
                    <div wire:loading wire:target="nuevoArchivo" class="mt-1 text-xs text-gray-400">Subiendo...</div>
                    @error('nuevoArchivo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                {{-- Historial --}}
                <div wire:key="historial-section">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Historial de modificaciones</label>
                    <div class="mt-2 space-y-2 max-h-40 overflow-y-auto">
                        @forelse ($historial as $log)
                            <div wire:key="card-log-{{ $log->id }}" class="text-xs text-gray-500 dark:text-gray-400">
                                <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $log->user?->name ?? 'Sistema' }}</span>
                                {{ $log->description }}
                                <span class="text-gray-400">· {{ $log->created_at->locale('es')->diffForHumans() }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">Sin actividad registrada todavía.</p>
                        @endforelse
                    </div>
                </div>
            @endif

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
