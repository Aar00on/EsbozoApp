<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief: "en el forms de crear nuevo cliente, agregar número de
 * identificación" — opcional, igual criterio que el resto de campos del
 * form de cliente (nada es obligatorio salvo teléfono/país, ver
 * `App\Livewire\Clientes\ClienteModal::rules()`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('identification_number')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('identification_number');
        });
    }
};
