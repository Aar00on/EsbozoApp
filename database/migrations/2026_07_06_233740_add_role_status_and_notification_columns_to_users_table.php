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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'user'])->default('user')->after('password');
            $table->enum('status', ['activo', 'inactivo', 'suspendido'])->default('activo')->after('role');
            $table->string('avatar_path')->nullable()->after('status');
            $table->boolean('notify_email')->default(true)->after('avatar_path');
            $table->boolean('notify_app')->default(true)->after('notify_email');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['role', 'status', 'avatar_path', 'notify_email', 'notify_app']);
        });
    }
};
