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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            // `slug` es el valor que ya vive guardado en `projects.service`
            // (columna string sin cambios, ver decisión de spec) — es el
            // identificador estable, NUNCA se edita desde la UI una vez
            // creado (evita romper el match con proyectos existentes). Solo
            // `name` es editable (brief: "modificar el nombre de los ya
            // existentes").
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        // Semilla con los 6 servicios que antes vivían hardcodeados en
        // Project::serviceLabels() — mismos slugs, mismas etiquetas, para
        // que los proyectos ya existentes seteados con estos valores
        // rendericen exactamente igual que antes de esta migración.
        DB::table('services')->insert([
            ['slug' => 'branding', 'name' => 'Branding', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'web', 'name' => 'Desarrollo Web', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'redes_sociales', 'name' => 'Redes Sociales', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'app', 'name' => 'Aplicación', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'ecommerce', 'name' => 'E-commerce', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'otro', 'name' => 'Otro', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
