<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->foreignId('folder_id')->nullable()->after('client_id')->constrained('contract_folders')->nullOnDelete();
            // `client_id` deja de ser la carpeta (ver docblock de
            // `create_contract_folders_table`) — pasa a ser una etiqueta
            // opcional de referencia dentro de la carpeta.
            $table->foreignId('client_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
            $table->foreignId('client_id')->nullable(false)->change();
        });
    }
};
