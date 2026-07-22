<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('board_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            // Notas libres de la tarjeta del tablero (brief: "agregar detalle
            // en las tarjetas, notas en la misma") — distintas de
            // `description` (la descripción del proyecto en sí).
            $table->text('card_notes')->nullable()->after('description');
        });

        // Todo proyecto existente cae en el tablero "General" (creado en la
        // migración anterior) para no quedar sin tablero.
        $generalBoardId = DB::table('boards')->where('name', 'General')->value('id');
        DB::table('projects')->whereNull('board_id')->update(['board_id' => $generalBoardId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['board_id']);
            $table->dropColumn(['board_id', 'card_notes']);
        });
    }
};
