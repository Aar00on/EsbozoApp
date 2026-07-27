<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cambios Lunes 27 de Julio (Clientes):
 * - `name`/`email` dejan de ser obligatorios en el form (brief: "no debería
 *   ser obligatorio... que sea posible registrar sin esos datos") — se
 *   vuelven nullable aquí para que la validación (ahora `nullable` en
 *   `ClienteModal::rules()`) no choque con una columna NOT NULL.
 * - `is_recurrente`: cliente que vuelve después de cierto tiempo (filtro +
 *   campo en crear/editar).
 * - `photo_path`: foto de perfil opcional (disco `public`, mismo patrón que
 *   `User::avatar_path`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->boolean('is_recurrente')->default(false)->after('is_vip');
            $table->string('photo_path')->nullable()->after('is_recurrente');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['is_recurrente', 'photo_path']);
            $table->string('name')->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
        });
    }
};
