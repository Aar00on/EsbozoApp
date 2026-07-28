<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adjuntos de una tarjeta del tablero — mismo patrón que
 * `project_attachments` (ver esa migración), ahora que Proyecto y Tarjeta
 * están separados (brief: "en el detalle de la tarjeta se eliminó... la
 * opción de adjuntar documentos y previsualizarlos"): esa funcionalidad
 * vivía en el detalle de tarjeta cuando una tarjeta ERA un proyecto: al
 * separarlas, `App\Models\Card` necesita su propia tabla de adjuntos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            // Ruta relativa dentro del disco `local` (no público) — se sirve
            // vía ruta propia que valida acceso, mismo criterio que
            // project_attachments.
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_attachments');
    }
};
