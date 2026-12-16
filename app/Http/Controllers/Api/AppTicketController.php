<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Models\BitacorasIncidencias;
use App\Models\Unidad;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API de la app móvil de tickets. Replica "Incidencias por revisar" del panel
 * (TicketController): listar, tomar, completar datos y resolver.
 */
class AppTicketController extends Controller
{
    /**
     * success: 1 = ok (token), 0 = datos inválidos, 2 = credenciales incorrectas, 3 = sin permiso de tickets
     */
    public function login(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'usuario'  => 'required|string|max:100',
            'password' => 'required|string|max:200',
        ]);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $admin = Administrador::where('usuario', $request->usuario)->where('activo', 1)->first();

        if (!$admin || !Hash::check((string) $request->password, $admin->password)) {
            return ['success' => 2];
        }

        // mismo permiso que la sección de tickets del panel
        if (!$admin->can('editor.sidebar.dashboard')) {
            return ['success' => 3];
        }

        $token = $admin->createToken('app-ticket')->plainTextToken;

        return ['success' => 1, 'token' => $token, 'nombre' => $admin->nombre];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return ['success' => 1];
    }

    /** Tickets pendientes y en proceso (igual que la tabla del panel). */
    public function tickets(Request $request)
    {
        $idUsuario = $request->user()->id;
        $unidades = Unidad::pluck('nombre', 'id');
        $usuarios = Administrador::pluck('nombre', 'id');

        $data = BitacorasIncidencias::whereIn('estado', [0, 1])
            ->orderBy('fecha_registro', 'ASC')
            ->get()
            ->map(function ($t) use ($unidades, $usuarios, $idUsuario) {
                $registro = Carbon::parse($t->fecha_registro ?? $t->fecha, 'America/El_Salvador');

                return [
                    'id'                 => $t->id,
                    'estado'             => (int) $t->estado,
                    'nombre_unidad'      => $unidades[$t->id_unidad] ?? 'Sin unidad',
                    'nombre_solicitante' => $t->nombre_solicitante,
                    'rustdesk_id'        => $t->rustdesk_id,
                    'fecha_registro'     => $registro->format('d-m-Y h:i A'),
                    'hace_cuanto'        => $registro->locale('es')->diffForHumans(),
                    'fecha'              => $t->fecha ? Carbon::parse($t->fecha)->format('Y-m-d') : null,
                    'tipo_incidente'     => $t->tipo_incidente,
                    'sistema_afectado'   => $t->sistema_afectado,
                    'nivel'              => $t->nivel ? (int) $t->nivel : null,
                    'medida_correctivas' => $t->medida_correctivas,
                    'observaciones'      => $t->observaciones,
                    'nombre_enproceso'   => $usuarios[$t->id_usuario_enproceso] ?? null,
                    'es_mio'             => (int) $t->id_usuario_enproceso === (int) $idUsuario,
                    'url_documento'      => $t->documento ? asset('storage/archivos/' . $t->documento) : null,
                ];
            });

        return ['success' => 1, 'data' => $data];
    }

    /** Completar / editar la información (igual a revisadoTicketCompletado). */
    public function guardar(Request $request, int $id)
    {
        $validar = Validator::make($request->all(), [
            'fecha'       => 'required|date',
            'nivel'       => 'required|in:1,2,3',
            'tipo'        => 'nullable|string|max:3000',
            'sistema'     => 'nullable|string|max:3000',
            'medida'      => 'nullable|string|max:3000',
            'observacion' => 'nullable|string|max:3000',
        ]);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $ticket = BitacorasIncidencias::where('id', $id)->first();

        // 2 = el ticket ya no existe o no está en proceso (hay que tomarlo primero, o ya se completó)
        if (!$ticket || (int) $ticket->estado !== 1) {
            return ['success' => 2];
        }

        // 4 = lo tomó otra persona: solo ella puede modificarlo
        if ((int) $ticket->id_usuario_enproceso !== (int) $request->user()->id) {
            return ['success' => 4];
        }

        $consulta = BitacorasIncidencias::where('id', $id);

        // (no se usa el conteo de filas: MySQL devuelve 0 si los datos no cambiaron)
        $consulta->update([
            'fecha'              => $request->fecha,
            'tipo_incidente'     => $request->tipo,
            'sistema_afectado'   => $request->sistema,
            'nivel'              => $request->nivel,
            'medida_correctivas' => $request->medida,
            'observaciones'      => $request->observacion,
        ]);

        return ['success' => 1];
    }

    /**
     * Avanza un paso: Pendiente -> En proceso (tomar) -> Completado (resolver).
     * success: 1 = ok, 0 = datos inválidos, 2 = el ticket cambió de estado (recargar), 3 = falta completar fecha/nivel,
     *          4 = lo tomó otra persona (solo ella puede resolverlo)
     */
    public function estado(Request $request, int $id)
    {
        $validar = Validator::make($request->all(), ['estado' => 'required|in:1,2']);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $nuevo = (int) $request->estado;

        DB::beginTransaction();

        try {
            $ticket = BitacorasIncidencias::where('id', $id)->lockForUpdate()->first();

            if (!$ticket || (int) $ticket->estado !== $nuevo - 1) {
                DB::rollback();
                return ['success' => 2];
            }

            if ($nuevo === 2 && (int) $ticket->id_usuario_enproceso !== (int) $request->user()->id) {
                DB::rollback();
                return ['success' => 4];
            }

            if ($nuevo === 2 && (empty($ticket->fecha) || empty($ticket->nivel))) {
                DB::rollback();
                return ['success' => 3];
            }

            $cambios = ['estado' => $nuevo];

            if ($nuevo === 1) { // EN PROCESO: queda a nombre de quien lo toma
                $cambios['fecha_enproceso'] = Carbon::now('America/El_Salvador');
                $cambios['id_usuario_enproceso'] = $request->user()->id;
            }

            BitacorasIncidencias::where('id', $id)->update($cambios);

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('app ticket estado: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }
}
