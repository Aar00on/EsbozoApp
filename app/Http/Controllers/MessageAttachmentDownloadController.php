<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sirve el adjunto de un mensaje de chat (ruta `/chat/adjuntos/{message}`).
 * Los archivos viven en el disco `local` (no público) — solo el emisor o el
 * destinatario de ESE mensaje puede acceder, mismo criterio de
 * `App\Http\Controllers\ProjectAttachmentDownloadController` pero aplicado
 * a la conversación 1 a 1 en vez de la asignación de un proyecto.
 *
 * Las imágenes se sirven "inline" (`Storage::response()`, sin forzar
 * descarga) para que `<img src>` las renderice directo en el hilo — ver
 * `Message::attachmentEsImagen()`, único lugar donde se decide ese criterio.
 * El resto de formatos fuerza descarga.
 */
class MessageAttachmentDownloadController extends Controller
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

        if ($message->attachmentEsImagen()) {
            return Storage::disk('local')->response($message->attachment_path, $message->attachment_name);
        }

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
    }
}
