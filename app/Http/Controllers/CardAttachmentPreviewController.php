<?php

namespace App\Http\Controllers;

use App\Models\CardAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Vista previa (inline, sin forzar descarga) de un adjunto de tarjeta —
 * ruta `/tablero/adjuntos/{attachment}/ver`. Mismo control de acceso que
 * `App\Http\Controllers\CardAttachmentDownloadController`.
 */
class CardAttachmentPreviewController extends Controller
{
    public function __invoke(CardAttachment $attachment): StreamedResponse
    {
        $attachment->load('card');
        $card = $attachment->card;

        abort_unless(
            auth()->user()->role === 'admin' || $card->assignedUsers()->where('users.id', auth()->id())->exists(),
            403,
            'No tienes permiso para ver este archivo.'
        );

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->response($attachment->path, $attachment->original_name);
    }
}
