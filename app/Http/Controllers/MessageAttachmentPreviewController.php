<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Vista previa (inline, sin forzar descarga) del adjunto de un mensaje de
 * chat — ruta `/chat/adjuntos/{message}/ver` (brief: "agregar una vista
 * previa a los archivos que se cargan a la plataforma... en los chats").
 * Mismo control de acceso que `MessageAttachmentDownloadController` (que
 * sigue existiendo, sin cambios de comportamiento, para el botón de
 * "descargar" explícito): el navegador decide qué hacer con el
 * `Content-Disposition: inline` — renderiza imágenes/PDF directo, o
 * descarga igual si no sabe mostrar ese tipo de archivo.
 */
class MessageAttachmentPreviewController extends Controller
{
    public function __invoke(Message $message): StreamedResponse
    {
        abort_unless(
            in_array(auth()->id(), [$message->sender_id, $message->recipient_id], true),
            403,
            'No tienes permiso para ver este archivo.'
        );

        abort_unless($message->attachment_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response($message->attachment_path, $message->attachment_name);
    }
}
