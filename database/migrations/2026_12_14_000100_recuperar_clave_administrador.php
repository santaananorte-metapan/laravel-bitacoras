<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Correo y token "recordarme" en administrador, y tabla de tokens para recuperar la contraseña. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administrador', function (Blueprint $table) {
            $table->string('email', 150)->nullable()->unique()->after('usuario');
            $table->rememberToken();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        Schema::table('administrador', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'remember_token']);
        });
    }
};
