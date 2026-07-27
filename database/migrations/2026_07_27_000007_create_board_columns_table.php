<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "debe agregarse la opción de añadir más columnas y tarjetas sin que
 * dependa de crear un nuevo proyecto, también de poder editar tanto las
 * columnas como las tarjetas creadas".
 *
 * Alcance elegido (decisión de scope, ver AskUserQuestion de esta fase): las
 * 4 columnas fijas del tablero (Pendiente/En progreso/Revisión/Completado,
 * ver `App\Livewire\Tablero\Index::columnas()`) siguen existiendo TAL CUAL
 * para las tarjetas de proyecto — no se tocan `Project::status`,
 * `progress`/`in_review`, Reportes ni Badge, que dependen de ese mapeo fijo.
 * Estas `board_columns` son columnas EXTRA, 100% personalizadas por el
 * admin, que aparecen a la derecha de las 4 fijas y solo alojan tarjetas
 * sueltas (`App\Models\Card`, sin proyecto asociado obligatorio).
 *
 * `is_closing_column` marca qué columna(s) cuentan como "tarea completada"
 * para el widget "Meta Semanal" del escritorio (junto con
 * `Project::completed_at`, que sigue alimentándose de la columna fija
 * "Completado" como ya hacía antes de esta fase).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_columns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            // Clave de una paleta curada y fija (ver
            // App\Models\BoardColumn::colorOptions()) — mismo criterio que
            // Label::colorOptions()/Badge::MAP, nunca color picker libre.
            $table->string('color')->default('amber');
            $table->boolean('is_closing_column')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_columns');
    }
};
