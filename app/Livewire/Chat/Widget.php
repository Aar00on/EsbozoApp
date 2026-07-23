<?php

namespace App\Livewire\Chat;

use App\Models\Message;
use App\Models\User;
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
     * Adjunto pendiente de enviar (brief: "adjuntar documentos, imágenes y
     * demás al lado del botón de enviar"). Sin restricción de tipo — solo
     * de tamaño (10MB, mismo límite que `Tablero\TarjetaModal::$nuevoArchivo`).
     */
    public $adjunto = null;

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
            ->where('name', 'like', '%'.$this->busqueda.'%')
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    /**
     * Conversaciones con al menos un mensaje ya intercambiado, más
     * recientes primero. El resto de usuarios (sin mensajes todavía) solo
     * aparece al buscar en la vista "nuevo chat" — ver
     * {@see usuariosBusqueda()}.
     *
     * @return Collection<int, User>
     */
    public function conversacionesRecientes(): Collection
    {
        $miId = auth()->id();

        $mensajes = Message::where('sender_id', $miId)->orWhere('recipient_id', $miId)->get();

        if ($mensajes->isEmpty()) {
            return collect();
        }

        $otrosIds = $mensajes
            ->map(fn (Message $m) => $m->sender_id === $miId ? $m->recipient_id : $m->sender_id)
            ->unique();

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
            ->sortByDesc(fn (User $u) => $u->ultimoMensaje->created_at)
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

        Message::create($datos);

        $this->body = '';
        $this->adjunto = null;
        $this->dispatch('mensaje-enviado');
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
            'noLeidosTotal' => Message::where('recipient_id', auth()->id())->whereNull('read_at')->count(),
        ]);
    }
}
