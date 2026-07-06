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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            // null = alerta para todos los usuarios.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->enum('type', [
                'pago_pendiente',
                'proyecto_retrasado',
                'nueva_solicitud',
                'entrega_proxima',
                'feedback',
                'pago_recibido',
                'cambios_solicitados',
                'cliente_nuevo',
                'proyecto_aprobado',
            ]);
            // Morph al módulo relacionado (Project, Invoice, Client, ...).
            $table->nullableMorphs('related');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
