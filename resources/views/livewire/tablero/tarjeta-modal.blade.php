{{--
    Modal Livewire anidado (hijo de App\Livewire\Tablero\Index o del tablero
    macro del admin). Mismo footgun de siempre: quien abre este componente
    debe tenerlo DENTRO de su propio <div> raíz.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-2xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 truncate">{{ $project->name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $project->client->name }}</p>
            </div>
            <button type="button" wire:click="cerrar" class="shrink-0 text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        @if ($flashMessage)
            <div
                x-data
                x-init="setTimeout(() => $wire.set('flashMessage', null), 3000)"
                class="mt-4 rounded-xl bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
            >
                {{ $flashMessage }}
            </div>
        @endif

        <div class="mt-6 space-y-6 max-h-[70vh] overflow-y-auto pr-1">
            {{-- Etiquetas --}}
            <div>
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Etiquetas (máximo 3)</label>
                    @if ($project->labels->count() < 3)
                        <button type="button" wire:click="toggleAgregarEtiqueta" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                            <x-icon name="plus" class="h-3.5 w-3.5" />
                            {{ $mostrarAgregarEtiqueta ? 'Ocultar' : 'Agregar etiquetas' }}
                        </button>
                    @endif
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @foreach ($project->labels as $label)
                        <span wire:key="label-chip-{{ $label->id }}" class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold {{ $label->chipClasses() }}" style="{{ $label->chipStyle() }}">
                            {{ $label->name }}
                            <button type="button" wire:click="toggleEtiqueta({{ $label->id }})" aria-label="Quitar etiqueta">
                                <x-icon name="x" class="h-3 w-3" />
                            </button>
                        </span>
                    @endforeach
                    @if ($project->labels->isEmpty())
                        <span class="text-xs text-gray-400">Sin etiquetas.</span>
                    @endif
                </div>

                @if ($mostrarAgregarEtiqueta && $project->labels->count() < 3)
                    <div class="mt-3 rounded-xl border border-gray-100 dark:border-gray-700 p-3">
                        @php $disponibles = $etiquetas->whereNotIn('id', $project->labels->pluck('id')); @endphp
                        @if ($disponibles->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                @foreach ($disponibles as $etiqueta)
                                    <button type="button" wire:key="label-option-{{ $etiqueta->id }}" wire:click="toggleEtiqueta({{ $etiqueta->id }})" class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold border border-dashed {{ $etiqueta->chipClasses() }}" style="{{ $etiqueta->chipStyle() }}">
                                        + {{ $etiqueta->name }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <form wire:submit.prevent="crearEtiqueta" class="mt-2 flex items-center gap-2">
                            <input type="text" wire:model="nuevaEtiquetaNombre" placeholder="Nueva etiqueta" class="flex-1 rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                            <select wire:model="nuevaEtiquetaColor" class="rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                @foreach (\App\Models\Label::colorOptions() as $classes => $label)
                                    <option value="{{ $classes }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            {{-- Color libre (brief: "paleta rgb") — opcional, manda sobre el select de arriba cuando se elige. --}}
                            <input type="color" wire:model="nuevaEtiquetaHex" title="Color libre (opcional)" class="h-8 w-8 shrink-0 rounded-lg border border-gray-200 dark:border-gray-600 bg-transparent p-0.5">
                            <button type="submit" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Crear</button>
                        </form>
                        @error('nuevaEtiquetaNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('nuevaEtiquetaHex') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            {{-- Notas --}}
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Notas</label>
                <textarea wire:model="cardNotes" rows="3" placeholder="Notas internas sobre esta tarjeta..." class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100"></textarea>
                @error('cardNotes') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                <button type="button" wire:click="guardarNotas" class="mt-2 rounded-full bg-primary-500 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                    Guardar notas
                </button>
            </div>

            {{-- Hitos --}}
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Hitos</label>
                <div class="mt-2 space-y-1.5">
                    @forelse ($project->milestones as $hito)
                        <div wire:key="hito-{{ $hito->id }}" class="flex items-center justify-between gap-2">
                            <label class="flex flex-1 min-w-0 items-center gap-2 text-sm">
                                <input type="checkbox" wire:click="toggleMilestone({{ $hito->id }})" @checked($hito->is_completed) class="shrink-0 rounded border-gray-300 text-primary-500 focus:ring-primary-400 dark:border-gray-600 dark:bg-gray-900">
                                <span class="truncate {{ $hito->is_completed ? 'line-through text-gray-400' : 'text-gray-700 dark:text-gray-200' }}">{{ $hito->title }}</span>
                            </label>
                            @if (auth()->user()->role === 'admin')
                                <button type="button" wire:click="eliminarHito({{ $hito->id }})" wire:confirm="¿Eliminar este hito?" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar hito">
                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                </button>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Sin hitos todavía.</p>
                    @endforelse
                </div>
                <form wire:submit.prevent="agregarHito" class="mt-2 flex items-center gap-2">
                    <input type="text" wire:model="newMilestoneTitle" placeholder="Nuevo hito" class="flex-1 rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                    <button type="submit" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">+ Hito</button>
                </form>
                @error('newMilestoneTitle') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            {{-- Adjuntos --}}
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Adjuntos</label>
                <div class="mt-2 space-y-1.5">
                    @forelse ($project->attachments as $adjunto)
                        <div wire:key="attachment-{{ $adjunto->id }}" class="flex items-center gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                            <a href="{{ route('proyectos.adjuntos.ver', $adjunto) }}" target="_blank" class="flex flex-1 min-w-0 items-center gap-2 truncate text-primary-500 hover:text-primary-600 dark:text-primary-400">
                                @if ($adjunto->esImagen())
                                    <img src="{{ route('proyectos.adjuntos.ver', $adjunto) }}" alt="{{ $adjunto->original_name }}" class="h-8 w-8 shrink-0 rounded object-cover">
                                @else
                                    <x-icon name="document" class="h-4 w-4 shrink-0" />
                                @endif
                                <span class="truncate">{{ $adjunto->original_name }}</span>
                            </a>
                            <a href="{{ route('proyectos.adjuntos.descargar', $adjunto) }}" class="shrink-0 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Descargar archivo">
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
                <form wire:submit.prevent="subirArchivo" class="mt-2 flex items-center gap-2">
                    <input type="file" wire:model="nuevoArchivo" class="flex-1 text-xs text-gray-600 dark:text-gray-300">
                    <button type="submit" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Subir</button>
                </form>
                <div wire:loading wire:target="nuevoArchivo" class="mt-1 text-xs text-gray-400">Subiendo...</div>
                @error('nuevoArchivo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            {{-- Historial --}}
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Historial de modificaciones</label>
                <div class="mt-2 space-y-2 max-h-40 overflow-y-auto">
                    @forelse ($project->activityLogs as $log)
                        <div wire:key="log-{{ $log->id }}" class="text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $log->user?->name ?? 'Sistema' }}</span>
                            {{ $log->description }}
                            <span class="text-gray-400">· {{ $log->created_at->locale('es')->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Sin actividad registrada todavía.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
