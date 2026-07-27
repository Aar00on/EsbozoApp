<?php

namespace App\Http\Controllers;

use App\Models\ClientContract;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga un contrato de cliente (ruta `/contratos/{contract}`) — admin-only
 * en toda la superficie (brief: "solo visible para el administrador"), mismo
 * criterio de disco `local` no público que
 * `App\Http\Controllers\ProjectAttachmentDownloadController`.
 */
class ClientContractDownloadController extends Controller
{
    public function __invoke(ClientContract $contract): StreamedResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403, 'No tienes permiso para descargar este archivo.');

        abort_unless(Storage::disk('local')->exists($contract->path), 404);

        return Storage::disk('local')->download($contract->path, $contract->original_name);
    }
}
