<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ID de RustDesk que deja la persona al crear el ticket público (para conectarse a su equipo). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bitacoras_incidencias', function (Blueprint $table) {
            $table->string('rustdesk_id', 30)->nullable()->after('nombre_solicitante');
        });
    }

    public function down(): void
    {
        Schema::table('bitacoras_incidencias', function (Blueprint $table) {
            $table->dropColumn('rustdesk_id');
        });
    }
};
