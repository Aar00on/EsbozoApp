<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Chatbot con IA (brief: "puedo pedirle al chatbot que lo busque por mi y lo
 * adjunte en nuestro chat"): el asistente se implementa como un usuario más
 * dentro del chat interno existente (`App\Models\Message`), marcado con
 * `is_bot`, para no duplicar el modelo de conversación 1 a 1 ya existente
 * (ver `App\Livewire\Chat\Widget`). Esta migración agrega la columna y
 * siembra ese usuario reservado — ver `App\Services\AsistenteIA`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_bot')->default(false)->after('role');
        });

        User::create([
            'name' => 'Asistente IA',
            'email' => 'asistente-ia@esbozo.app',
            'password' => Hash::make(Str::random(40)),
            'role' => 'user',
            'status' => 'activo',
            'is_bot' => true,
        ]);
    }

    public function down(): void
    {
        User::where('is_bot', true)->forceDelete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_bot');
        });
    }
};
