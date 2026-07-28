<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gastos fijos diarios de la agencia (Internet/Luz/Oficina) que alimentan el
 * Cotizador de precios (brief: "genera un cotizador de precios de
 * productos teniendo en cuenta el costo del personal"). Mismo patrón que
 * `exchange_rates` (App\Models\ExchangeRate): un registro nuevo por cada
 * actualización en vez de UPDATE in-place, para conservar historial de
 * cuánto costaba operar en cada momento — el cotizador siempre usa el más
 * reciente (ver `OverheadExpense::latestSetting()`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overhead_expenses', function (Blueprint $table) {
            $table->id();
            $table->decimal('internet', 8, 2)->default(0);
            $table->decimal('luz', 8, 2)->default(0);
            $table->decimal('oficina', 8, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Semilla con los valores de la tabla de costos vigente de la
        // agencia (Internet $1.70/día, Luz $2.23/día, Oficina $12.77/día —
        // suman los $16.70/día que ya se ve reflejado en "Dia + Gastos" de
        // cada empleado en esa tabla) para que el cotizador funcione desde
        // ya sin que el admin tenga que configurarlo primero.
        DB::table('overhead_expenses')->insert([
            'internet' => 1.70,
            'luz' => 2.23,
            'oficina' => 12.77,
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('overhead_expenses');
    }
};
