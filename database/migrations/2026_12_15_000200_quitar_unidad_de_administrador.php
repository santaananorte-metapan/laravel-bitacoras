<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La unidad del usuario solo servía para los usuarios de rol "ticket", que ya no existen:
 * ahora cada ticket guarda su propia unidad (bitacoras_incidencias.id_unidad).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('administrador', 'id_unidad')) {
            return;
        }

        // La llave foránea puede no existir según cómo se creó la base en cada servidor
        $llaves = DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'administrador'
              AND COLUMN_NAME = 'id_unidad' AND REFERENCED_TABLE_NAME IS NOT NULL");

        Schema::table('administrador', function (Blueprint $table) use ($llaves) {
            foreach ($llaves as $llave) {
                $table->dropForeign($llave->CONSTRAINT_NAME);
            }
            $table->dropColumn('id_unidad');
        });
    }

    public function down(): void
    {
        Schema::table('administrador', function (Blueprint $table) {
            $table->foreignId('id_unidad')->nullable()->after('activo')->constrained('unidad')->nullOnDelete();
        });
    }
};
