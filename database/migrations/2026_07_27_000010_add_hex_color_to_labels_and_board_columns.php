<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "mejorar etiquetas, agregando más colores, puedes crear una
 * selección de paleta rgb, cmyk y así para que sea más variado elegir el
 * color de las etiquetas, al igual que con las tarjetas [sus etiquetas] y
 * las columnas que se agreguen como nuevas".
 *
 * CMYK no es un concepto útil en pantalla (CSS/navegadores trabajan en RGB;
 * CMYK es de impresión) — se interpreta como "selector de color libre", que
 * es exactamente lo que da `<input type="color">` nativo del navegador (un
 * selector RGB completo con soporte de hex). `hex_color` es NULLABLE y
 * ADITIVO: cuando está vacío, se sigue usando la paleta curada existente
 * (`color_classes`/`color`, clases Tailwind — purge-safe); cuando el usuario
 * elige un color libre, `hex_color` manda y se aplica vía `style` inline en
 * vez de clases (Tailwind JIT no puede generar clases para un hex
 * arbitrario en runtime).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('labels', function (Blueprint $table) {
            $table->string('hex_color', 7)->nullable()->after('color_classes');
        });

        Schema::table('board_columns', function (Blueprint $table) {
            $table->string('hex_color', 7)->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('labels', function (Blueprint $table) {
            $table->dropColumn('hex_color');
        });

        Schema::table('board_columns', function (Blueprint $table) {
            $table->dropColumn('hex_color');
        });
    }
};
