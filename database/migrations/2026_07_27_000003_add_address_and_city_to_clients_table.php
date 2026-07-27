<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "tampoco debe pedirme dirección y ciudad al crear nueva factura,
 * ese dato ya está registrado al crear al cliente... tomar el dato desde el
 * registro del cliente" — hasta ahora dirección/ciudad SOLO existían como
 * snapshot en `invoices` (capturadas a mano en cada factura), el cliente no
 * las guardaba. Se agregan aquí para que sí haya de dónde tomarlas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('address')->nullable()->after('country');
            $table->string('city')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['address', 'city']);
        });
    }
};
