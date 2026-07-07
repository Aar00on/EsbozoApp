<div class="relative" x-data @click.outside="$wire.close()">
    <button type="button" wire:click="toggle"
        class="relative flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition"
        aria-label="Notificaciones">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-primary-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        <div class="absolute right-0 z-40 mt-2 w-80 sm:w-96 rounded-2xl bg-gray-900 text-white shadow-xl overflow-hidden">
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
                    <button
                        type="button"
                        wire:key="dropdown-alert-{{ $alert->id }}"
                        wire:click="abrir({{ $alert->id }})"
                        @if (! $tieneRecurso) disabled @endif
                        class="flex w-full gap-3 px-5 py-3 text-left {{ $alert->read_at ? 'opacity-60' : '' }} {{ $tieneRecurso ? 'hover:bg-white/5 cursor-pointer' : 'cursor-default' }}"
                    >
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10">
                            <x-icon name="{{ $meta['icon'] }}" class="h-3.5 w-3.5 text-white" />
                        </span>
                        <p class="text-sm leading-snug text-gray-100">{{ $alert->body ?: $alert->title }}</p>
                    </button>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-gray-400">
                        No tienes notificaciones por ahora.
                    </p>
                @endforelse
            </div>
        </div>
    @endif
</div>
