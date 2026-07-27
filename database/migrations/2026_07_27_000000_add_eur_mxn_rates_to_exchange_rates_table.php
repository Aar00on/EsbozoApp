<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La conversión de divisa al crear/editar una factura (brief: "si pongo 250
 * dólares y quiero cambiar a euro, siguen siendo 250... necesito que haga la
 * conversión") necesita tasas USD→EUR y USD→MXN además de la ya existente
 * USD→COP — `App\Console\Commands\SyncExchangeRate` las sincroniza desde la
 * misma respuesta de la API (no hace falta una segunda llamada HTTP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->decimal('usd_to_eur', 12, 4)->nullable()->after('usd_to_cop');
            $table->decimal('usd_to_mxn', 12, 4)->nullable()->after('usd_to_eur');
        });
    }

    public function down(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->dropColumn(['usd_to_eur', 'usd_to_mxn']);
        });
    }
};
