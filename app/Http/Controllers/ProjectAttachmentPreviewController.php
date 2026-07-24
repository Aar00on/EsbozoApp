<?php

namespace App\Http\Controllers;

use App\Models\ProjectAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Vista previa (inline, sin forzar descarga) de un adjunto de proyecto —
 * ruta `/proyectos/adjuntos/{attachment}/ver` (brief: "agregar una vista
 * previa a los archivos... en los archivos adjuntos dentro de las tarjetas
 * de mi tablero"). Mismo control de acceso que
 * `ProjectAttachmentDownloadController` (que sigue existiendo, sin cambios
 * de comportamiento, para el botón de "descargar" explícito).
 */
class ProjectAttachmentPreviewController extends Controller
{
    public function __invoke(ProjectAttachment $attachment): StreamedResponse
    {
        $attachment->load('project');
        $project = $attachment->project;

        abort_unless(
            auth()->user()->role === 'admin' || $project->assignedUsers()->where('users.id', auth()->id())->exists(),
            403,
            'No tienes permiso para ver este archivo.'
        );

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->response($attachment->path, $attachment->original_name);
    }
}
