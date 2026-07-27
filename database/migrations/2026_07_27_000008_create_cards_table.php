<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tarjeta suelta del tablero, sin proyecto asociado obligatorio (ver
 * docblock de la migración `create_board_columns_table`). Deliberadamente
 * más simple que una tarjeta de proyecto: sin hitos, sin adjuntos, sin
 * historial de actividad — esas son features de gestión formal de proyectos
 * (`App\Models\Project`), no de una tarea rápida de tablero. Si más adelante
 * se necesita esa paridad, es una fase aparte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_column_id')->nullable()->constrained()->nullOnDelete();
            // Vínculo opcional a cliente (brief: la tarjeta suelta puede
            // asociarse a un cliente para el botón "Facturable" y para
            // mostrar de qué cliente es, sin exigir un Proyecto formal).
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
