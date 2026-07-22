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
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            // Cuántos pesos colombianos equivalen a 1 dólar. Se guarda un
            // registro nuevo por cada sync diario (historial), en vez de
            // sobreescribir una sola fila — así queda trazable cuándo
            // cambió el valor y no se pierde el dato de días anteriores.
            $table->decimal('usd_to_cop', 12, 4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
