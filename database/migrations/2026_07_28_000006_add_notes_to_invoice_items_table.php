<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nota/detalle opcional por concepto de "Servicio a facturar" (brief:
 * "agregar... una descripción o notas a cada concepto para dejar más
 * detalles del servicio a facturar") — distinta de `description` (el
 * nombre corto del servicio, una sola línea): esta es texto libre más largo
 * para detalles adicionales, se muestra tanto en el form como en el PDF.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
