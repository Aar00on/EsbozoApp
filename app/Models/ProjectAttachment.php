<?php

namespace App\Models;

use Database\Factories\ProjectAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Archivo adjunto a una tarjeta/proyecto (brief: "poderse adjuntar archivos
 * de distintos formatos"). `path` es relativo al disco `local`
 * (FILESYSTEM_DISK=local) — se descarga vía ruta propia
 * (`App\Http\Controllers\ProjectAttachmentDownloadController`) que valida
 * que el usuario tenga acceso al proyecto, no vía URL pública directa.
 */
#[Fillable(['project_id', 'user_id', 'original_name', 'path', 'mime_type', 'size'])]
class ProjectAttachment extends Model
{
    /** @use HasFactory<ProjectAttachmentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determina si el adjunto debe mostrarse como miniatura de imagen en la
     * tarjeta del tablero en vez de un ícono de documento genérico — mismo
     * criterio que `Message::attachmentEsImagen()`.
     */
    public function esImagen(): bool
    {
        return $this->mime_type !== null && str_starts_with($this->mime_type, 'image/');
    }
}
