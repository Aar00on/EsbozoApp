<?php

namespace App\Livewire\Chat;

use App\Models\Message;
use App\Models\User;
use App\Services\AsistenteIA;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Burbuja de chat flotante (esquina inferior derecha, montada una sola vez
 * en `layouts.app` — persiste en TODAS las páginas). Reemplaza la página
 * completa `/chat` que existía antes (brief: "elimina el chat del
 * sidebar... que sea accesible desde la esquina derecha inferior como una
 * burbuja... lista de chats recientes... poder agregar un nuevo chat con
 * otro usuario que se deba buscar").
 *
 * Un solo componente con 3 "vistas" internas (lista / nuevo / hilo), mismo
 * patrón que `App\Livewire\NotificationsDropdown` ya usa con open/closed —
 * evita el footgun de Livewire full-page para un widget que debe sobrevivir
 * a la navegación entre páginas.
 */
class Widget extends Component
{
    use WithFileUploads;

    public bool $open = false;

    /**
     * @var 'lista'|'nuevo'|'hilo'
     */
    public string $vista = 'lista';

    public ?int $conversationUserId = null;

    public string $body = '';

    public string $busqueda = '';

    /**
     * Línea base de no leídos para detectar mensajes NUEVOS entre un
     * render y el siguiente (brief: "agregar un sonido de notificación
     * cuando... llega un nuevo mensaje en los chats") — se inicializa en
     * `mount()` con el conteo actual para no sonar por no leídos que ya
     * existían al cargar la página, y se actualiza en cada `render()`.
     */
    public int $noLeidosConocidos = 0;

    /**
     * Adjunto pendiente de enviar (brief: "adjuntar documentos, imágenes y
     * demás al lado del botón de enviar"). Sin restricción de tipo — solo
     * de tamaño (10MB, mismo límite que `Tablero\TarjetaModal::$nuevoArchivo`).
     */
    public $adjunto = null;

    public function mount(): void
    {
        $this->noLeidosConocidos = $this->noLeidosTotal();
    }

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function volverALista(): void
    {
        $this->vista = 'lista';
        $this->conversationUserId = null;
        $this->busqueda = '';
        $this->adjunto = null;
        $this->body = '';
    }

    public function mostrarNuevoChat(): void
    {
        $this->vista = 'nuevo';
        $this->busqueda = '';
    }

    /**
     * Abre el hilo con `$userId` — se usa tanto al hacer clic en un chat
     * reciente como al elegir un resultado de la búsqueda de "nuevo chat"
     * (no hace falta crear nada: la "conversación" nace con el primer
     * mensaje que se envíe).
     */
    public function abrirHilo(int $userId): void
    {
        $this->conversationUserId = $userId;
        $this->vista = 'hilo';
        $this->busqueda = '';
        $this->marcarConversacionLeida();
    }

    /**
     * Acceso directo al "Asistente IA" desde su propia burbuja flotante
     * (brief: "el acceso del chat bot como burbuja de chat encima de la
     * burbuja de chat de usuarios") — abre el panel directo en el hilo del
     * asistente, sin pasar por la lista de conversaciones.
     */
    public function abrirChatAsistente(): void
    {
        $asistente = $this->asistenteIA();

        if (! $asistente) {
            return;
        }

        $this->open = true;
        $this->abrirHilo($asistente->id);
    }

    private function asistenteIA(): ?User
    {
        return User::where('is_bot', true)->first();
    }

    private function noLeidosTotal(): int
    {
        return Message::where('recipient_id', auth()->id())->whereNull('read_at')->count();
    }

    /**
     * No leídos específicamente del "Asistente IA", para el badge de su
     * propia burbuja (independiente de `noLeidosTotal`, que ya lo incluye).
     */
    private function noLeidosDelAsistente(): int
    {
        $asistente = $this->asistenteIA();

        if (! $asistente) {
            return 0;
        }

        return Message::where('sender_id', $asistente->id)
            ->where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Resultados de la búsqueda de usuario para "nuevo chat" — cualquier
     * usuario activo salvo uno mismo, sin importar si ya hay mensajes con
     * él (a diferencia de {@see conversacionesRecientes()}).
     *
     * @return Collection<int, User>
     */
    public function usuariosBusqueda(): Collection
    {
        if (trim($this->busqueda) === '') {
            return collect();
        }

        return User::where('status', 'activo')
            ->where('id', '!=', auth()->id())
            ->where('is_bot', false)
            ->where('name', 'like', '%'.$this->busqueda.'%')
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    /**
     * Conversaciones con al menos un mensaje ya intercambiado, más
     * recientes primero. El resto de usuarios (sin mensajes todavía) solo
     * aparece al buscar en la vista "nuevo chat" — ver
     * {@see usuariosBusqueda()} — salvo el "Asistente IA" (brief: "podrias
     * implementar el chatbot con ia"), que siempre se incluye aquí aunque
     * todavía no tenga mensajes, para no obligar a buscarlo. Igual que
     * cualquier otro contacto, si nunca ha habido mensajes con él queda al
     * final del orden por fecha (ver el fallback de época 0 abajo).
     *
     * @return Collection<int, User>
     */
    public function conversacionesRecientes(): Collection
    {
        $miId = auth()->id();

        $mensajes = Message::where('sender_id', $miId)->orWhere('recipient_id', $miId)->get();

        $otrosIds = $mensajes
            ->map(fn (Message $m) => $m->sender_id === $miId ? $m->recipient_id : $m->sender_id)
            ->unique();

        $asistente = User::where('is_bot', true)->first();

        if ($asistente && ! $otrosIds->contains($asistente->id)) {
            $otrosIds = $otrosIds->push($asistente->id);
        }

        if ($otrosIds->isEmpty()) {
            return collect();
        }

        return User::whereIn('id', $otrosIds)
            ->get()
            ->map(function (User $usuario) use ($miId, $mensajes) {
                $delHilo = $mensajes->filter(
                    fn (Message $m) => ($m->sender_id === $miId && $m->recipient_id === $usuario->id)
                        || ($m->sender_id === $usuario->id && $m->recipient_id === $miId)
                );

                $usuario->ultimoMensaje = $delHilo->sortByDesc('created_at')->first();
                $usuario->noLeidos = $delHilo->where('recipient_id', $miId)->whereNull('read_at')->count();

                return $usuario;
            })
            ->sortByDesc(fn (User $u) => $u->ultimoMensaje?->created_at ?? Carbon::createFromTimestamp(0))
            ->values();
    }

    public function conversationUser(): ?User
    {
        return $this->conversationUserId ? User::find($this->conversationUserId) : null;
    }

    /**
     * @return Collection<int, Message>
     */
    public function mensajes(): Collection
    {
        if (! $this->conversationUserId) {
            return collect();
        }

        $miId = auth()->id();
        $otroId = $this->conversationUserId;

        return Message::where(function ($q) use ($miId, $otroId) {
            $q->where('sender_id', $miId)->where('recipient_id', $otroId);
        })->orWhere(function ($q) use ($miId, $otroId) {
            $q->where('sender_id', $otroId)->where('recipient_id', $miId);
        })->orderBy('created_at')->get();
    }

    public function quitarAdjunto(): void
    {
        $this->adjunto = null;
    }

    /**
     * Un mensaje puede ser solo texto, solo adjunto, o ambos — pero no
     * ninguno de los dos (mismo criterio que WhatsApp/Messenger: se puede
     * enviar una imagen sin pie de foto).
     */
    public function enviar(): void
    {
        if (! $this->conversationUserId) {
            return;
        }

        $this->validate([
            'body' => ['nullable', 'string', 'max:4000'],
            'adjunto' => ['nullable', 'file', 'max:10240'],
        ]);

        if (trim($this->body) === '' && ! $this->adjunto) {
            $this->addError('body', 'Escribe un mensaje o adjunta un archivo.');

            return;
        }

        $datos = [
            'sender_id' => auth()->id(),
            'recipient_id' => $this->conversationUserId,
            'body' => trim($this->body),
        ];

        if ($this->adjunto) {
            $carpeta = 'chat-attachments/'.min(auth()->id(), $this->conversationUserId).'-'.max(auth()->id(), $this->conversationUserId);
            $path = $this->adjunto->store($carpeta, 'local');

            $datos['attachment_path'] = $path;
            $datos['attachment_name'] = $this->adjunto->getClientOriginalName();
            $datos['attachment_mime'] = $this->adjunto->getMimeType();
            $datos['attachment_size'] = $this->adjunto->getSize();
        }

        $mensajeEnviado = Message::create($datos);

        $this->body = '';
        $this->adjunto = null;
        $this->dispatch('mensaje-enviado');

        $destinatario = $this->conversationUser();

        if ($destinatario?->is_bot) {
            $this->responderConAsistenteIA($destinatario, $mensajeEnviado);
        }
    }

    /**
     * Genera y guarda la respuesta del "Asistente IA" al mensaje que el
     * usuario le acaba de enviar — ver `App\Services\AsistenteIA`. Se
     * ejecuta de forma síncrona (sin cola) porque el hosting compartido de
     * este proyecto no corre workers persistentes (mismo criterio que
     * `AlertObserver` para el correo). Cualquier fallo de la API se
     * convierte en un mensaje de error legible en vez de romper el envío
     * del mensaje original del usuario.
     */
    private function responderConAsistenteIA(User $asistente, Message $mensajeUsuario): void
    {
        $usuario = auth()->user();

        $historial = Message::where(function ($q) use ($usuario, $asistente) {
            $q->where('sender_id', $usuario->id)->where('recipient_id', $asistente->id);
        })->orWhere(function ($q) use ($usuario, $asistente) {
            $q->where('sender_id', $asistente->id)->where('recipient_id', $usuario->id);
        })
            ->where('id', '!=', $mensajeUsuario->id)
            ->orderBy('created_at')
            ->limit(20)
            ->get();

        try {
            $respuesta = app(AsistenteIA::class)->responder($usuario, $mensajeUsuario->body, $historial);
        } catch (\Throwable $e) {
            report($e);
            $respuesta = [
                'body' => 'Tuve un problema para procesar tu mensaje. Intenta de nuevo en un momento.',
                'attachment' => null,
            ];
        }

        $datosRespuesta = [
            'sender_id' => $asistente->id,
            'recipient_id' => $usuario->id,
            'body' => $respuesta['body'],
        ];

        if ($respuesta['attachment']) {
            $datosRespuesta['attachment_path'] = $respuesta['attachment']['path'];
            $datosRespuesta['attachment_name'] = $respuesta['attachment']['name'];
            $datosRespuesta['attachment_mime'] = $respuesta['attachment']['mime'];
            $datosRespuesta['attachment_size'] = $respuesta['attachment']['size'];
        }

        Message::create($datosRespuesta);
    }

    /**
     * Marca como leídos los mensajes recibidos en el hilo abierto — se
     * llama al abrir el hilo y en cada ciclo de `wire:poll` mientras sigue
     * abierto, así un mensaje que llega mientras el hilo está visible
     * también se marca leído.
     */
    private function marcarConversacionLeida(): void
    {
        if (! $this->conversationUserId) {
            return;
        }

        Message::where('sender_id', $this->conversationUserId)
            ->where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function render()
    {
        if ($this->vista === 'hilo') {
            $this->marcarConversacionLeida();
        }

        $noLeidosTotal = $this->noLeidosTotal();

        // Un mensaje nuevo de OTRO usuario es la única forma en que este
        // conteo puede subir entre un render y el siguiente (las acciones
        // propias del componente solo lo bajan) — dispara el sonido global
        // (ver layouts.app) solo cuando efectivamente sube, no en cada poll.
        if ($noLeidosTotal > $this->noLeidosConocidos) {
            $this->dispatch('sonido-notificacion');
        }

        $this->noLeidosConocidos = $noLeidosTotal;

        // El gateo real de qué se le muestra al usuario ocurre en la vista
        // (`@if ($open)`) — aquí solo se evita computar lo que no aplica a
        // la vista interna activa (lista/nuevo/hilo), sin depender también
        // de $open: eso simplifica los tests (no hace falta abrir la
        // burbuja para poder probar cada vista por separado).
        return view('livewire.chat.widget', [
            'conversaciones' => $this->vista === 'lista' ? $this->conversacionesRecientes() : collect(),
            'conversationUser' => $this->vista === 'hilo' ? $this->conversationUser() : null,
            'mensajes' => $this->vista === 'hilo' ? $this->mensajes() : collect(),
            'resultadosBusqueda' => $this->vista === 'nuevo' ? $this->usuariosBusqueda() : collect(),
            'noLeidosTotal' => $noLeidosTotal,
            'noLeidosAsistente' => $this->noLeidosDelAsistente(),
        ]);
    }
}
