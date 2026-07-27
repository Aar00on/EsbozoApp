<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brief: "aún no me permite agregar columnas a los tableros... además se
 * debe separar proyecto de tarjeta, no deben ser lo mismo, ya que las
 * tarjetas son tareas asignadas que se deben crear desde mi tablero como
 * administrador".
 *
 * Reemplaza el sistema anterior (4 columnas FIJAS y hardcodeadas en
 * `App\Livewire\Tablero\Index::columnas()`/`columnaMeta()`, que mapeaban
 * `Project::progress`/`in_review` — ver esos métodos, ahora eliminados) por
 * columnas reales en `board_columns`, exactamente iguales en estatus a
 * cualquier columna que el admin agregue después. Se siembran estas 4 como
 * punto de partida (mismos nombres/colores que ya conocían los usuarios)
 * para no dejar el tablero vacío tras la migración.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Solo siembra si la tabla está vacía — no duplica columnas si esta
        // migración corre después de que el admin ya haya creado las suyas.
        if (DB::table('board_columns')->count() > 0) {
            return;
        }

        $now = now();

        DB::table('board_columns')->insert([
            ['name' => 'Pendiente', 'position' => 0, 'color' => 'amber', 'is_closing_column' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'En progreso', 'position' => 1, 'color' => 'blue', 'is_closing_column' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Revisión', 'position' => 2, 'color' => 'violet', 'is_closing_column' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Completado', 'position' => 3, 'color' => 'emerald', 'is_closing_column' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('board_columns')
            ->whereIn('name', ['Pendiente', 'En progreso', 'Revisión', 'Completado'])
            ->where('position', '<=', 3)
            ->delete();
    }
};
