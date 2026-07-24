@props(['title', 'subtitle' => null])

<header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between px-6 sm:px-8 py-6 bg-surface dark:bg-surface-dark">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
        @endif
    </div>

    {{--
        Responsive: en mobile el buscador ocupa su propia fila (ancho
        completo) y debajo va una fila con [tema + campana] a la izquierda y
        las acciones (que pueden ser varios botones, ver Dashboard) agrupadas
        y envueltas juntas a la derecha — evita que un botón individual
        termine solo en su propia línea, chocando con la campana.
    --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        @isset($search)
            <div class="w-full sm:w-auto">{{ $search }}</div>
        @endisset

        <div class="flex items-center justify-between gap-3 sm:justify-end">
            <div class="flex items-center gap-2 shrink-0">
                <livewire:theme-toggle />
                {{-- wire:poll: antes este componente solo se refrescaba al navegar entre páginas; ahora también detecta alerts nuevas para el sonido de notificación (ver NotificationsDropdown::render()). --}}
                <livewire:notifications-dropdown wire:poll.30s />
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center justify-end gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    </div>
</header>
