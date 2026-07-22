<?php

namespace App\Models;

use Database\Factories\BoardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tablero nombrado (brief: "añadir la opción de agregar más tableros y
 * cambiar nombre a los ya creados") — agrupación administrativa de
 * proyectos, independiente de quién esté asignado a cada uno. El tablero
 * "General" (creado por la migración) es donde caen los proyectos que no se
 * asignen explícitamente a otro.
 */
#[Fillable(['name'])]
class Board extends Model
{
    /** @use HasFactory<BoardFactory> */
    use HasFactory;

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
