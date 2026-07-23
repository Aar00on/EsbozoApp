<div class="relative" x-data @click.outside="$wire.close()">
    <button type="button" wire:click="toggle"
        class="relative flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-gray-200 transition"
        aria-label="Notificaciones">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-primary-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:ring-gray-800">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        {{-- El panel ya es oscuro de fábrica (fidelidad al mockup); en dark solo
             necesita un ring para no fundirse con el fondo gray-900. --}}
        {{-- w-[calc(100vw-2rem)] evita que el panel se desborde en pantallas
             angostas (320-360px): al estar anclado con `right-0` al ícono de
             campana (no al viewport), un ancho fijo de 320px puede salirse
             por la izquierda si la campana no está pegada al borde. --}}
        <div class="absolute right-0 z-40 mt-2 w-[calc(100vw-2rem)] max-w-xs sm:max-w-sm rounded-2xl bg-gray-900 text-white shadow-xl dark:ring-1 dark:ring-white/10 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="text-base font-semibold">Notificaciones</h3>
                <a href="{{ route('notificaciones.index') }}" class="text-xs font-medium text-primary-400 hover:text-primary-300">
                    Ver todas las notificaciones
                </a>
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-white/10">
                @forelse ($alerts as $alert)
                    @php
                        $meta = \App\Models\Alert::typeMeta()[$alert->type] ?? ['icon' => 'info'];
                        $tieneRecurso = $alert->related_type !== null;
                    @endphp
                    <div
                        wire:key="dropdown-alert-{{ $alert->id }}"
                        class="flex items-start gap-1 px-5 py-3 {{ $alert->read_at ? 'opacity-60' : '' }}"
                    >
                        <button
                            type="button"
                            wire:click="abrir({{ $alert->id }})"
                            @if (! $tieneRecurso) disabled @endif
                            class="flex flex-1 min-w-0 gap-3 text-left {{ $tieneRecurso ? 'hover:opacity-80 cursor-pointer' : 'cursor-default' }}"
                        >
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10">
                                <x-icon name="{{ $meta['icon'] }}" class="h-3.5 w-3.5 text-white" />
                            </span>
                            <p class="text-sm leading-snug text-gray-100">{{ $alert->body ?: $alert->title }}</p>
                        </button>

                        <button
                            type="button"
                            wire:click="eliminar({{ $alert->id }})"
                            wire:confirm="¿Eliminar esta notificación?"
                            class="shrink-0 rounded-full p-1.5 text-white/40 hover:bg-white/10 hover:text-red-400"
                            aria-label="Eliminar notificación"
                        >
                            <x-icon name="trash" class="h-3.5 w-3.5" />
                        </button>
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-gray-400">
                        No tienes notificaciones por ahora.
                    </p>
                @endforelse
            </div>
        </div>
    @endif
</div>
