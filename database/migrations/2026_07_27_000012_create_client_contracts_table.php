<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "se debe crear una sección de contratos de clientes solo visible
 * para el administrador, donde dentro de carpetas se pueda organizar los
 * contratos de cada cliente".
 *
 * Alcance elegido (ver AskUserQuestion de esta fase): "una carpeta
 * automática por cliente" — no hay una tabla `folders` separada ni
 * organización manual; cada `Client` YA ES su propia carpeta (agrupación
 * implícita por `client_id`), consistente con `App\Models\ProjectAttachment`
 * (adjuntos de proyecto tampoco tienen carpetas propias, se agrupan por
 * `project_id`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            // Ruta relativa dentro del disco `local` (no público) — se sirve
            // vía controlador propio que valida rol admin, mismo criterio
            // que ProjectAttachmentDownloadController/PreviewController.
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contracts');
    }
};
