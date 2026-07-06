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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->decimal('estimated_cost', 12, 2);
            $table->enum('service', ['branding', 'web', 'redes_sociales', 'app', 'ecommerce', 'otro']);
            $table->date('order_date');
            // Nota: due_date >= order_date es una regla de validación de formulario
            // (fase posterior, junto al modal), no un constraint de DB.
            $table->date('due_date');
            $table->text('description');
            $table->boolean('in_review')->default(false);
            // Cacheado: recalculado por MilestoneObserver cada vez que cambian
            // los hitos del proyecto. Ver Project::recalculateProgress().
            $table->unsignedTinyInteger('progress')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
