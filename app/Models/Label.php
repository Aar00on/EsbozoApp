<?php

namespace App\Models;

use Database\Factories\LabelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Etiqueta reutilizable para tarjetas del tablero (brief: "agregar opción de
 * crear etiquetas máximo 3" por tarjeta — el máximo se valida en
 * `App\Livewire\Tablero\TarjetaModal::agregarEtiqueta()`, no aquí).
 */
#[Fillable(['name', 'color_classes'])]
class Label extends Model
{
    /** @use HasFactory<LabelFactory> */
    use HasFactory;

    /**
     * Paleta curada de colores para el selector — mismo patrón que
     * `App\Models\Alert::typeMeta()`/`Badge::MAP` (clases Tailwind fijas,
     * nunca color picker libre).
     *
     * @return array<string, string>
     */
    public static function colorOptions(): array
    {
        return [
            'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300' => 'Rojo',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' => 'Ámbar',
            'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300' => 'Azul',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' => 'Verde',
            'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300' => 'Violeta',
            'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => 'Gris',
        ];
    }

    /**
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }
}
