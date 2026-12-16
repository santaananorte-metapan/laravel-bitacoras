<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Jobs\EnviarNotificacion;
use App\Models\BitacorasIncidencias;
use App\Models\Unidad;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Página pública (sin iniciar sesión) para crear un ticket de soporte:
 * la persona elige su Unidad y describe el problema (foto opcional).
 */
class TicketPublicoController extends Controller
{
    public function vista()
    {
        $unidades = Unidad::orderBy('nombre')->get(['id', 'nombre']);

        return view('frontend.ticket.crear', compact('unidades'));
    }

    public function guardar(Request $request)
    {
        // Campo trampa: las personas no lo ven, los bots lo llenan
        if ($request->filled('sitio_web')) {
            return ['success' => 1, 'numero' => 0];
        }

        $datos = $request->validate([
            'unidad'    => ['required', 'integer', 'exists:unidad,id'],
            'nombre'    => ['required', 'string', 'max:100'],
            'rustdesk'  => ['nullable', 'string', 'max:30'],
            'problema'  => ['required', 'string', 'max:2000'],
            'documento' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'unidad.required'   => 'Seleccione su unidad.',
            'unidad.exists'     => 'Seleccione una unidad de la lista.',
            'nombre.required'   => 'Escriba su nombre.',
            'nombre.max'        => 'El nombre no debe pasar de 100 caracteres.',
            'rustdesk.max'      => 'El ID de RustDesk no debe pasar de 30 caracteres.',
            'problema.required' => 'Describa el problema.',
            'problema.max'      => 'La descripción no debe pasar de 2000 caracteres.',
            'documento.mimes'   => 'Formatos permitidos: .png .jpg .jpeg .pdf',
            'documento.max'     => 'El archivo no debe superar los 5 MB.',
        ]);

        try {
            $ahora = Carbon::now('America/El_Salvador');

            $ticket = new BitacorasIncidencias();
            $ticket->id_usuario         = null;
            $ticket->id_unidad          = $datos['unidad'];
            $ticket->nombre_solicitante = trim($datos['nombre']);
            $ticket->rustdesk_id        = isset($datos['rustdesk']) && trim($datos['rustdesk']) !== '' ? trim($datos['rustdesk']) : null;
            $ticket->fecha_registro     = $ahora;
            $ticket->fecha              = $ahora->toDateString();
            $ticket->tipo_incidente     = trim($datos['problema']);
            $ticket->nivel              = 1;
            $ticket->estado             = 0;
            $ticket->documento          = null;

            if ($request->hasFile('documento') && $request->file('documento')->isValid()) {
                $archivo = Str::random(15) . '_' . $ahora->format('YmdHis') . '.' . strtolower($request->file('documento')->getClientOriginalExtension());
                Storage::disk('archivos')->putFileAs('', $request->file('documento'), $archivo);
                $ticket->documento = $archivo;
            }

            $ticket->save();
        } catch (\Throwable $e) {
            Log::error('ticket público: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json(['success' => 99], 500);
        }

        // Aviso push a todos los dispositivos con la app de tickets
        $unidad = Unidad::where('id', $ticket->id_unidad)->value('nombre');
        dispatch(new EnviarNotificacion('Ticket #' . $ticket->id, $unidad ?? 'Sin unidad'));

        return ['success' => 1, 'numero' => $ticket->id];
    }
}
