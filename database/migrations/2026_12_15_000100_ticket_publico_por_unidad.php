<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los tickets ya no los crea un usuario por unidad: se crean desde una página
 * pública donde la persona elige su Unidad y escribe su nombre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bitacoras_incidencias', function (Blueprint $table) {
            // Un ticket público no tiene usuario
            $table->unsignedBigInteger('id_usuario')->nullable()->change();

            $table->foreignId('id_unidad')->nullable()->after('id_usuario')->constrained('unidad');
            $table->string('nombre_solicitante', 100)->nullable()->after('id_unidad');
        });

        // Tickets anteriores: la unidad era la del usuario que lo creó
        DB::statement('UPDATE bitacoras_incidencias b
            JOIN administrador a ON a.id = b.id_usuario
            SET b.id_unidad = a.id_unidad
            WHERE b.id_unidad IS NULL AND a.id_unidad IS NOT NULL');

        // Los usuarios de rol "ticket" (uno por unidad) ya no se usan: se eliminan
        // junto con el rol y su permiso, y sus tickets quedan como tickets públicos.
        $rolTicket = DB::table('roles')->where('name', 'ticket')->value('id');

        if ($rolTicket) {
            $idsTicket = DB::table('model_has_roles')
                ->where('role_id', $rolTicket)
                ->pluck('model_id');

            // Se guarda el nombre del usuario como solicitante y se suelta el usuario
            DB::table('bitacoras_incidencias as b')
                ->join('administrador as a', 'a.id', '=', 'b.id_usuario')
                ->whereIn('b.id_usuario', $idsTicket)
                ->update([
                    'b.nombre_solicitante' => DB::raw('COALESCE(b.nombre_solicitante, LEFT(a.nombre, 100))'),
                    'b.id_usuario'         => null,
                ]);

            $idsPermisos = DB::table('role_has_permissions')->where('role_id', $rolTicket)->pluck('permission_id');

            DB::table('model_has_roles')->where('role_id', $rolTicket)->delete();
            DB::table('role_has_permissions')->where('role_id', $rolTicket)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $idsPermisos)->delete();

            // Solo se borran los permisos que ningún otro rol usa
            DB::table('permissions')
                ->whereIn('id', $idsPermisos)
                ->whereNotIn('id', DB::table('role_has_permissions')->select('permission_id'))
                ->delete();

            DB::table('roles')->where('id', $rolTicket)->delete();

            // Usuarios que solo tenían el rol ticket
            DB::table('administrador')
                ->whereIn('id', $idsTicket)
                ->whereNotIn('id', DB::table('model_has_roles')->select('model_id'))
                ->delete();
        }

        app()['cache']->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        Schema::table('bitacoras_incidencias', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_unidad');
            $table->dropColumn('nombre_solicitante');
        });
    }
};
