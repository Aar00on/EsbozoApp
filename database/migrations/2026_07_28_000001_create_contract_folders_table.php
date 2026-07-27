<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "la sección de contratos no debe crearse una carpeta por cada
 * cliente creado, el mismo administrador debe tener la opción de agregar
 * carpeta desde la sección de contratos" — reemplaza el alcance anterior
 * ("una carpeta automática por cliente", ver docblock de
 * `create_client_contracts_table`) por carpetas reales, creadas a mano por
 * el admin. `client_contracts.folder_id` (siguiente migración) es la nueva
 * organización primaria; `client_id` pasa a ser una etiqueta opcional de
 * referencia dentro de la carpeta, no la carpeta en sí.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_folders');
    }
};
