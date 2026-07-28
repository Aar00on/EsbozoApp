<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de modificaciones de una tarjeta — mismo patrón que
 * `project_activity_logs` (ver esa migración y docblock de
 * `create_card_attachments_table`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_activity_logs');
    }
};
