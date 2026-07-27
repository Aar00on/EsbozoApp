<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contactos del proyecto para un cliente (brief: "debe haber una opción de
 * contacto, que será la persona con la que nos comunicaremos para el
 * proyecto, también debe haber una opción para agregar más de uno") — tabla
 * aparte en vez de una sola columna porque el brief pide explícitamente
 * poder tener varios por cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contacts');
    }
};
