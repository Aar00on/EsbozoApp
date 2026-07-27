<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "la meta semanal del apartado de escritorio debe ser por las tareas
 * realizadas durante la semana, de lunes a viernes" — necesita saber CUÁNDO
 * una tarjeta llegó a la columna "Completado", no solo que está completada
 * ahora mismo (`progress = 100` no tiene fecha). Se marca/limpia en
 * `App\Livewire\Tablero\Index::aplicarColumna()` (única fuente de verdad del
 * mapeo columna → estado, compartida con el tablero admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable()->after('due_date');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('completed_at');
        });
    }
};
