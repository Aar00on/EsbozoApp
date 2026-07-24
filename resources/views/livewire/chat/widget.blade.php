{{--
    Burbuja de chat flotante, montada una sola vez en resources/views/layouts/app.blade.php
    (persiste en todas las páginas). NO es un componente full-page — vive
    dentro del layout, así que no aplica el footgun de "único <div> raíz
    para modales anidados" (aquí no hay componentes hijos anidados).
--}}
<div class="fixed bottom-6 right-6 z-50 flex flex-col items-end" x-data @click.outside="$wire.close()">
    @if ($open)
        {{-- w-[calc(100vw-3rem)] evita que el panel se desborde en pantallas
             muy angostas (320px) — max-w-xs/sm (320/384px) son el ancho
             "ideal" real cuando sí cabe. --}}
        <div class="mb-3 w-[calc(100vw-3rem)] max-w-xs sm:max-w-sm h-[30rem] max-h-[70vh] rounded-2xl bg-white dark:bg-gray-800 shadow-2xl dark:ring-1 dark:ring-white/10 overflow-hidden flex flex-col">
            {{-- Header --}}
            <div class="flex items-center justify-between gap-2 px-4 py-3 bg-primary-500 text-white shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    @if ($vista !== 'lista')
                        <button type="button" wire:click="volverALista" class="shrink-0 rounded-full p-1 hover:bg-white/10" aria-label="Volver">
                            <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
                        </button>
                    @endif
                    <h3 class="text-sm font-bold truncate">
                        @if ($vista === 'hilo' && $conversationUser)
                            {{ $conversationUser->name }}
                        @elseif ($vista === 'nuevo')
                            Nuevo chat
                        @else
                            Chat
                        @endif
                    </h3>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    @if ($vista === 'lista')
                        <button type="button" wire:click="mostrarNuevoChat" class="rounded-full p-1.5 hover:bg-white/10" aria-label="Nuevo chat">
                            <x-icon name="plus" class="h-4 w-4" />
                        </button>
                    @endif
                    <button type="button" wire:click="close" class="rounded-full p-1.5 hover:bg-white/10" aria-label="Cerrar chat">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            {{-- Body --}}
            <div class="flex-1 min-h-0 overflow-y-auto">
                @if ($vista === 'lista')
                    <div class="divide-y divide-gray-50 dark:divide-gray-700">
                        @forelse ($conversaciones as $usuario)
                            <button
                                type="button"
                                wire:click="abrirHilo({{ $usuario->id }})"
                                wire:key="widget-conv-{{ $usuario->id }}"
                                class="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50"
                            >
                                <div class="h-9 w-9 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 flex items-center justify-center text-sm font-semibold overflow-hidden">
                                    @if ($usuario->avatar_path)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($usuario->avatar_path) }}" alt="{{ $usuario->name }}" class="h-full w-full object-cover">
                                    @else
                                        {{ \Illuminate\Support\Str::of($usuario->name)->substr(0, 1)->upper() }}
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                                            {{ $usuario->name }}
                                            @if ($usuario->is_bot)
                                                <span class="ml-1 rounded-full bg-primary-100 dark:bg-primary-500/20 px-1.5 py-0.5 text-[9px] font-bold text-primary-600 dark:text-primary-300 align-middle">IA</span>
                                            @endif
                                        </p>
                                        <span class="shrink-0 text-[10px] text-gray-400 dark:text-gray-500">{{ $usuario->ultimoMensaje?->created_at?->diffForHumans(null, true) }}</span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                        @if ($usuario->ultimoMensaje)
                                            {{ $usuario->ultimoMensaje->body !== '' ? $usuario->ultimoMensaje->body : 'Archivo adjunto' }}
                                        @else
                                            Pregúntame por facturas o archivos de tus proyectos.
                                        @endif
                                    </p>
                                </div>
                                @if ($usuario->noLeidos > 0)
                                    <span class="shrink-0 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-primary-500 px-1 text-[10px] font-bold leading-none text-white">
                                        {{ $usuario->noLeidos > 99 ? '99+' : $usuario->noLeidos }}
                                    </span>
                                @endif
                            </button>
                        @empty
                            <div class="flex flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                                <x-icon name="chat" class="h-8 w-8 text-gray-300 dark:text-gray-600" />
                                <p class="text-sm text-gray-400">Todavía no tienes chats.</p>
                                <button type="button" wire:click="mostrarNuevoChat" class="inline-flex items-center gap-2 rounded-full bg-primary-500 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                                    <x-icon name="plus" class="h-3.5 w-3.5" />
                                    Nuevo chat
                                </button>
                            </div>
                        @endforelse
                    </div>
                @elseif ($vista === 'nuevo')
                    <div class="p-3">
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                            <input
                                type="search"
                                wire:model.live.debounce.300ms="busqueda"
                                placeholder="Buscar usuario por nombre..."
                                autofocus
                                class="w-full rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500"
                            >
                        </div>

                        <div class="mt-2 space-y-1">
                            @forelse ($resultadosBusqueda as $usuario)
                                <button
                                    type="button"
                                    wire:click="abrirHilo({{ $usuario->id }})"
                                    wire:key="widget-busqueda-{{ $usuario->id }}"
                                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50"
                                >
                                    <div class="h-8 w-8 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 flex items-center justify-center text-xs font-semibold">
                                        {{ \Illuminate\Support\Str::of($usuario->name)->substr(0, 1)->upper() }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">{{ $usuario->name }}</p>
                                        <p class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ $usuario->role === 'admin' ? 'Administrador' : 'Empleado' }}</p>
                                    </div>
                                </button>
                            @empty
                                @if (trim($busqueda) !== '')
                                    <p class="px-3 py-4 text-center text-xs text-gray-400">Sin resultados para "{{ $busqueda }}".</p>
                                @else
                                    <p class="px-3 py-4 text-center text-xs text-gray-400">Escribe un nombre para buscar.</p>
                                @endif
                            @endforelse
                        </div>
                    </div>
                @elseif ($vista === 'hilo')
                    {{--
                        wire:key atado al último mensaje: cualquier mensaje
                        nuevo (propio o recibido por wire:poll) hace que
                        Livewire trate este div como un nodo NUEVO en vez de
                        parchear el existente, así Alpine vuelve a correr
                        x-init y el hilo siempre baja al mensaje más reciente
                        — sin esto, un mensaje que llega por poll mientras el
                        scroll ya estaba abajo no movía la vista (brief: "que
                        el más reciente se vea abajo").
                    --}}
                    <div
                        wire:key="hilo-mensajes-{{ optional($mensajes->last())->id }}-{{ $mensajes->count() }}"
                        x-data
                        x-init="$el.scrollTop = $el.scrollHeight"
                        class="h-full overflow-y-auto px-4 py-3 space-y-2"
                    >
                        @forelse ($mensajes as $mensaje)
                            @php $esMio = $mensaje->sender_id === auth()->id(); @endphp
                            <div wire:key="widget-msg-{{ $mensaje->id }}" class="flex {{ $esMio ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[80%] rounded-2xl px-3 py-2 text-sm {{ $esMio ? 'bg-primary-500 text-white' : 'bg-gray-100 text-gray-900 dark:bg-gray-700 dark:text-gray-100' }}">
                                    @if ($mensaje->attachment_path)
                                        @if ($mensaje->attachmentEsImagen())
                                            <div class="relative">
                                                <a href="{{ route('chat.adjuntos.ver', $mensaje) }}" target="_blank" class="block">
                                                    <img src="{{ route('chat.adjuntos.ver', $mensaje) }}" alt="{{ $mensaje->attachment_name }}" class="max-h-40 w-full rounded-lg object-cover">
                                                </a>
                                                <a href="{{ route('chat.adjuntos.descargar', $mensaje) }}" class="absolute top-1.5 right-1.5 rounded-full bg-black/50 p-1.5 text-white hover:bg-black/70" aria-label="Descargar imagen">
                                                    <x-icon name="download" class="h-3.5 w-3.5" />
                                                </a>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-1">
                                                <a
                                                    href="{{ route('chat.adjuntos.ver', $mensaje) }}"
                                                    target="_blank"
                                                    class="flex flex-1 min-w-0 items-center gap-2 rounded-lg px-2 py-1.5 {{ $esMio ? 'bg-white/10 hover:bg-white/20' : 'bg-white hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-900' }}"
                                                >
                                                    <x-icon name="document" class="h-4 w-4 shrink-0" />
                                                    <span class="text-xs truncate">{{ $mensaje->attachment_name }}</span>
                                                </a>
                                                <a
                                                    href="{{ route('chat.adjuntos.descargar', $mensaje) }}"
                                                    class="shrink-0 rounded-full p-1.5 {{ $esMio ? 'text-white/80 hover:bg-white/20' : 'text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                                                    aria-label="Descargar archivo"
                                                >
                                                    <x-icon name="download" class="h-3.5 w-3.5" />
                                                </a>
                                            </div>
                                        @endif
                                    @endif
                                    @if ($mensaje->body !== '')
                                        <p class="whitespace-pre-wrap break-words {{ $mensaje->attachment_path ? 'mt-1.5' : '' }}">{{ $mensaje->body }}</p>
                                    @endif
                                    <p class="mt-0.5 text-[10px] {{ $esMio ? 'text-white/70' : 'text-gray-400 dark:text-gray-400' }}">{{ $mensaje->created_at->format('d M, H:i') }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-gray-400">¡Escribe el primer mensaje!</p>
                        @endforelse
                    </div>
                @endif
            </div>

            @if ($vista === 'hilo')
                @if ($adjunto)
                    <div class="flex items-center gap-2 border-t border-gray-100 dark:border-gray-700 px-3 pt-2 shrink-0">
                        <div class="flex flex-1 items-center gap-2 rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-1.5 min-w-0">
                            <x-icon name="paperclip" class="h-3.5 w-3.5 shrink-0 text-gray-500 dark:text-gray-300" />
                            <span class="text-xs text-gray-600 dark:text-gray-300 truncate">{{ $adjunto->getClientOriginalName() }}</span>
                        </div>
                        <button type="button" wire:click="quitarAdjunto" class="shrink-0 rounded-full p-1 text-gray-400 hover:bg-gray-100 hover:text-red-500 dark:hover:bg-gray-700" aria-label="Quitar adjunto">
                            <x-icon name="x" class="h-3.5 w-3.5" />
                        </button>
                    </div>
                @endif

                <form wire:submit.prevent="enviar" class="flex items-center gap-2 border-t border-gray-100 dark:border-gray-700 px-3 py-3 shrink-0" x-data>
                    <input type="file" wire:model="adjunto" x-ref="adjuntoInput" class="hidden">
                    <button
                        type="button"
                        @click="$refs.adjuntoInput.click()"
                        wire:loading.attr="disabled"
                        wire:target="adjunto"
                        class="shrink-0 inline-flex items-center justify-center rounded-full p-2.5 text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700/50"
                        aria-label="Adjuntar archivo"
                    >
                        <x-icon name="paperclip" class="h-4 w-4" />
                    </button>
                    <input
                        type="text"
                        wire:model="body"
                        placeholder="Escribe un mensaje..."
                        autocomplete="off"
                        class="flex-1 rounded-full border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    <button type="submit" class="shrink-0 inline-flex items-center justify-center rounded-full bg-primary-500 p-2.5 text-white hover:bg-primary-600" aria-label="Enviar mensaje">
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>
                <div wire:loading wire:target="adjunto" class="px-4 pb-1.5 text-[11px] text-gray-400">Subiendo archivo...</div>
                @error('body') <p class="px-4 pb-2 text-[11px] text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                @error('adjunto') <p class="px-4 pb-2 text-[11px] text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            @endif
        </div>
    @endif

    {{--
        Burbuja de acceso directo al "Asistente IA", apilada ENCIMA de la
        burbuja de chat de usuarios (brief: "agrega el acceso del chat bot
        como burbuja de chat encima de la burbuja de chat de usuarios").
        Siempre visible (no depende de $open) — un clic abre el panel
        directo en el hilo del asistente, sin pasar por la lista.
    --}}
    <button
        type="button"
        wire:click="abrirChatAsistente"
        class="relative mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white text-primary-500 shadow-xl ring-2 ring-primary-500 hover:bg-primary-50 dark:bg-gray-800 dark:text-primary-400 dark:ring-primary-400 dark:hover:bg-gray-700 transition"
        aria-label="Abrir chat con el Asistente IA"
    >
        <x-icon name="sparkle" class="h-5 w-5" />
        @if ($noLeidosAsistente > 0)
            <span class="absolute -top-1 -right-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:ring-gray-900">
                {{ $noLeidosAsistente > 99 ? '99+' : $noLeidosAsistente }}
            </span>
        @endif
    </button>

    <button
        type="button"
        wire:click="toggle"
        wire:poll.{{ $open ? '5s' : '25s' }}
        class="relative flex h-14 w-14 items-center justify-center rounded-full bg-primary-500 text-white shadow-xl hover:bg-primary-600 transition"
        aria-label="{{ $open ? 'Cerrar chat' : 'Abrir chat' }}"
    >
        <x-icon name="{{ $open ? 'x' : 'chat' }}" class="h-6 w-6" />
        @if (! $open && $noLeidosTotal > 0)
            <span class="absolute -top-1 -right-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:ring-gray-900">
                {{ $noLeidosTotal > 99 ? '99+' : $noLeidosTotal }}
            </span>
        @endif
    </button>
</div>
