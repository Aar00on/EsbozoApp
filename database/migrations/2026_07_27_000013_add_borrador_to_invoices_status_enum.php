<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bug de producción: `invoices.status` es un ENUM de MySQL
 * (`create_invoices_table`) que nunca incluyó 'borrador' (agregado en
 * `App\Models\Invoice::borradorDelMes()`, fase del botón "Facturable").
 * SQLite (tests) no valida el set de un enum — se guarda como TEXT libre —
 * así que los tests pasaban en verde mientras producción (MySQL real)
 * fallaba con "Data truncated for column 'status'" al insertar 'borrador'.
 *
 * `doctrine/dbal` no está instalado (no hay `->change()` fiable para
 * enums), así que se amplía el enum con SQL crudo. `sqlite` no tiene ALTER
 * de tipo enum (no aplica: la columna ya acepta cualquier string ahí), así
 * que el `DB::statement` solo corre en MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY status ENUM('pagada', 'pendiente', 'vencida', 'en_progreso', 'anulada', 'borrador') NOT NULL DEFAULT 'pendiente'");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY status ENUM('pagada', 'pendiente', 'vencida', 'en_progreso', 'anulada') NOT NULL DEFAULT 'pendiente'");
        }
    }
};
