<?php

namespace App\Http\Controllers;

use App\Models\ProjectAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga un adjunto de proyecto (ruta `/proyectos/adjuntos/{attachment}`).
 * Los archivos viven en el disco `local` (no público) — se sirven aquí, no
 * vía URL directa, para poder validar acceso: mismo criterio de visibilidad
 * que `App\Livewire\Proyectos\Ficha` (admin o responsable asignado al
 * proyecto dueño del adjunto).
 */
class ProjectAttachmentDownloadController extends Controller
{
    public function __invoke(ProjectAttachment $attachment): StreamedResponse
    {
        $attachment->load('project');
        $project = $attachment->project;

        abort_unless(
            auth()->user()->role === 'admin' || $project->assignedUsers()->where('users.id', auth()->id())->exists(),
            403,
            'No tienes permiso para descargar este archivo.'
        );

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
