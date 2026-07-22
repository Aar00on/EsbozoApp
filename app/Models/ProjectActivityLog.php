<?php

namespace App\Models;

use Database\Factories\ProjectActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de modificaciones de una tarjeta/proyecto (brief: "agregar un
 * historial de modificaciones"). Se registra una entrada cada vez que algo
 * relevante de la tarjeta cambia (mover de columna, editar notas, etc.) —
 * ver `App\Livewire\Tablero\Index::moverColumna()` y
 * `App\Livewire\Tablero\TarjetaModal`.
 */
#[Fillable(['project_id', 'user_id', 'description'])]
class ProjectActivityLog extends Model
{
    /** @use HasFactory<ProjectActivityLogFactory> */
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
}
