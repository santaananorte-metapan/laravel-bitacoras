<?php

namespace App\Http\Controllers;

use App\Models\BitacorasIncidencias;
use App\Models\Unidad;
use App\Jobs\EnviarNotificacion;
use Carbon\Carbon;

class ApiNotificacion extends Controller
{


    public function enviarNotificacion()
    {
        dispatch(new EnviarNotificacion("Enviado desde Laravel", "Notificación de prueba"));

        return "enviado";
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
