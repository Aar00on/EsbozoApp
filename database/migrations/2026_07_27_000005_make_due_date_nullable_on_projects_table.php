<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "la fecha de entrega no debe ser obligatoria, debido a que hay
 * tareas que no tienen fecha límite". `Project::status` (accessor) ya
 * maneja `due_date` nulo de forma defensiva (ver el `!== null` en su
 * cálculo de "Atrasado"), así que no hace falta tocar esa lógica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->date('due_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->date('due_date')->nullable(false)->change();
        });
    }
};
