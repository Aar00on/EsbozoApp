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
 *
 * Color: `color_classes` (paleta curada, Tailwind) sigue siendo el default;
 * `hex_color` es opcional y, cuando está presente, manda sobre
 * `color_classes` vía `style` inline (brief: "más variado elegir el color...
 * paleta rgb" — ver docblock de la migración `add_hex_color_to_labels_and_board_columns`).
 */
#[Fillable(['name', 'color_classes', 'hex_color'])]
class Label extends Model
{
    /** @use HasFactory<LabelFactory> */
    use HasFactory;

    /**
     * Paleta curada de colores para el selector — mismo patrón que
     * `App\Models\Alert::typeMeta()`/`Badge::MAP` (clases Tailwind fijas,
     * purge-safe). Es el punto de partida rápido; `hex_color` cubre el caso
     * de "quiero un color específico que no está aquí".
     *
     * @return array<string, string>
     */
    public static function colorOptions(): array
    {
        return [
            'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300' => 'Rojo',
            'bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300' => 'Naranja',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' => 'Ámbar',
            'bg-lime-50 text-lime-600 dark:bg-lime-500/15 dark:text-lime-300' => 'Lima',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' => 'Verde',
            'bg-teal-50 text-teal-600 dark:bg-teal-500/15 dark:text-teal-300' => 'Verde azulado',
            'bg-cyan-50 text-cyan-600 dark:bg-cyan-500/15 dark:text-cyan-300' => 'Cian',
            'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300' => 'Celeste',
            'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300' => 'Azul',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' => 'Índigo',
            'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300' => 'Violeta',
            'bg-fuchsia-50 text-fuchsia-600 dark:bg-fuchsia-500/15 dark:text-fuchsia-300' => 'Fucsia',
            'bg-pink-50 text-pink-600 dark:bg-pink-500/15 dark:text-pink-300' => 'Rosa',
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300' => 'Rosado',
            'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => 'Gris',
        ];
    }

    /**
     * Clases Tailwind a aplicar — vacío cuando hay `hex_color` (ese caso se
     * resuelve vía `chipStyle()` en su lugar, para no chocar con el inline
     * style).
     */
    public function chipClasses(): string
    {
        return $this->hex_color ? '' : (string) $this->color_classes;
    }

    /**
     * `style` inline con el color libre elegido — fondo tenue + texto en el
     * color exacto, imitando el patrón visual bg-50/text-600 de la paleta
     * curada pero con cualquier hex.
     */
    public function chipStyle(): string
    {
        if (! $this->hex_color) {
            return '';
        }

        return "background-color: {$this->hex_color}1a; color: {$this->hex_color};";
    }

    /**
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }
}
