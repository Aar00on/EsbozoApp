<div class="relative" x-data @click.outside="$wire.close()">
    <button type="button" wire:click="toggle"
        class="relative flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition"
        aria-label="Notificaciones">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($unreadCount > 0)
            <span class="absolute top-1.5 right-1.5 h-2.5 w-2.5 rounded-full bg-primary-500 ring-2 ring-white"></span>
        @endif
    </button>

    @if ($open)
        <div class="absolute right-0 z-40 mt-2 w-80 sm:w-96 rounded-2xl bg-gray-900 text-white shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="text-base font-semibold">Notificaciones</h3>
                <a href="#" class="text-xs font-medium text-primary-400 hover:text-primary-300">
                    Ver todas las notificaciones
                </a>
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-white/10">
                @forelse ($alerts as $alert)
                    <div class="flex gap-3 px-5 py-3 {{ $alert->read_at ? 'opacity-60' : '' }}">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10">
                            <x-icon name="info" class="h-3.5 w-3.5 text-white" />
                        </span>
                        <p class="text-sm leading-snug text-gray-100">{{ $alert->body ?: $alert->title }}</p>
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
