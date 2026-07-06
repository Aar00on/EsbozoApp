<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('country');
            $table->enum('type', ['corporativo', 'particular', 'otro'])->default('otro');

            // `status` es el valor mostrado/consultado en toda la app: lo fuerza
            // el observer de Invoice a `con_deuda` si el cliente tiene facturas
            // pendiente/vencida. `manual_status` es una columna "sombra" interna
            // (no listada explícitamente en el modelo de datos del brief) que
            // recuerda la última selección manual (activo/inactivo) para poder
            // "conservarla" cuando la deuda se salda — sin ella no hay forma de
            // saber a qué valor manual volver. Ver Client::recalculateStatus().
            $table->enum('status', ['activo', 'con_deuda', 'inactivo'])->default('activo');
            $table->enum('manual_status', ['activo', 'inactivo'])->default('activo');

            $table->boolean('is_vip')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
