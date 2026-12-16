<?php

namespace App\Http\Controllers;

use App\Models\Administrador;
use App\Models\BitacorasIncidencias;
use App\Models\Unidad;
use App\Jobs\EnviarNotificacion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ApiNotificacion extends Controller
{


    public function enviarNotificacion()
    {

        $tituloNoti = "Enviado desde Laravel";
        $mensajeNoti = "Siii";

        // Obtener todos los tokens no nulos de la tabla Administrador
        $tokens = Administrador::whereNotNull('onesignal_player_id')
            ->where('onesignal_player_id', '!=', '')
            ->pluck('onesignal_player_id')
            ->toArray();

        if (empty($tokens)) {
            return "No hay administradores con token registrado";
        }

        dispatch(new EnviarNotificacion($tokens, $tituloNoti, $mensajeNoti));

        return "enviado";
    }


    /**
     * Vincula el dispositivo (ID de suscripción push de OneSignal) a un administrador.
     * La app envía usuario + contraseña del panel y el ID que devuelve
     * OneSignal.User.pushSubscription.id.
     *
     * success: 1 = vinculado, 0 = datos inválidos, 2 = credenciales incorrectas
     */
    public function registrarOneSignal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'usuario'      => 'required|string|max:100',
            'password'     => 'required|string|max:200',
            'onesignal_id' => 'required|string|max:300',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => 0]);
        }

        $admin = Administrador::where('usuario', $request->usuario)
            ->where('activo', 1)
            ->first();

        if (!$admin || !Hash::check((string) $request->password, $admin->password)) {
            return response()->json(['success' => 2]);
        }

        // un dispositivo pertenece a un solo administrador
        Administrador::where('onesignal_player_id', $request->onesignal_id)
            ->where('id', '!=', $admin->id)
            ->update(['onesignal_player_id' => null]);

        $admin->onesignal_player_id = $request->onesignal_id;
        $admin->save();

        return response()->json(['success' => 1, 'nombre' => $admin->nombre]);
    }


    public function listaTicketPendientes()
    {
        try {
            $arrayTicket = BitacorasIncidencias::where('estado', 0)
                ->orderBy('fecha_registro', 'asc')
                ->get();

            $data = $arrayTicket->map(function ($ticket) {

                // la unidad viene en el ticket (los públicos no tienen usuario)
                $nombreUnidad = Unidad::where('id', $ticket->id_unidad)->value('nombre');

                return [
                    'id'                 => $ticket->id,
                    'id_usuario'         => $ticket->id_usuario,
                    'fecha_registro'     => Carbon::parse($ticket->fecha_registro)
                        ->format('d-m-Y h:i A'),
                    'fecha'              => Carbon::parse($ticket->fecha)
                        ->format('d-m-Y'),
                    'tipo_incidente'     => $ticket->tipo_incidente,
                    'sistema_afectado'   => $ticket->sistema_afectado,
                    'nivel'              => $ticket->nivel,
                    'medida_correctivas' => $ticket->medida_correctivas,
                    'observaciones'      => $ticket->observaciones,
                    'estado'             => $ticket->estado,
                    'fecha_solucionado'  => $ticket->fecha_solucionado,
                    'nombre_unidad'      => $nombreUnidad ?? 'Sin unidad',
                    'nombre_solicitante' => $ticket->nombre_solicitante,
                ];
            });

            return response()->json([
                'success' => 1,
                'data'    => $data
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => 0,
                'data'    => []
            ], 200);
        }
    }


}
