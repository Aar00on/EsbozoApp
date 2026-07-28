<?php

namespace App\Http\Controllers;

use App\Models\CardAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga un adjunto de tarjeta (ruta `/tablero/adjuntos/{attachment}`).
 * Mismo criterio de acceso que `App\Http\Controllers\ProjectAttachmentDownloadController`:
 * admin o responsable asignado a la tarjeta dueña del adjunto.
 */
class CardAttachmentDownloadController extends Controller
{
    public function __invoke(CardAttachment $attachment): StreamedResponse
    {
        $attachment->load('card');
        $card = $attachment->card;

        abort_unless(
            auth()->user()->role === 'admin' || $card->assignedUsers()->where('users.id', auth()->id())->exists(),
            403,
            'No tienes permiso para descargar este archivo.'
        );

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
