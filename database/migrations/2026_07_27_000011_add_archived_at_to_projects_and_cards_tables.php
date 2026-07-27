<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "debe crearse la opción de un archivo de tareas organizado por
 * clientes y que al momento de archivar una tarea ya hecha aparezca dentro
 * del archivo y se deba buscar con un filtro".
 *
 * "Archivar" es una acción MANUAL y distinta de "completar" (columna
 * Completado / `completed_at`) — una tarjeta puede estar completada sin
 * estar archivada todavía; solo desaparece del tablero activo cuando se
 * archiva explícitamente. También distinta de "eliminar" (soft delete real,
 * `deleted_at`): archivar es reversible y la tarjeta sigue siendo consultable
 * en `App\Livewire\Archivo\Index`, no es un borrado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('completed_at');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
