<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "tampoco debe pedirme dirección y ciudad al crear nueva
 * factura... tomar el dato desde el registro del cliente" — el form ya no
 * las pide (ver FacturaModal), se toman de `Client::address`/`Client::city`
 * al guardar, que son opcionales. Estas columnas deben poder quedar en null
 * cuando el cliente no tiene esos datos registrados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('client_address')->nullable()->change();
            $table->string('client_city')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('client_address')->nullable(false)->change();
            $table->string('client_city')->nullable(false)->change();
        });
    }
};
