<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Models\BitacorasIncidencias;
use App\Models\Unidad;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TicketController extends Controller
{

    public function __construct(){
        $this->middleware('auth');
    }


    public function indexTicketPendientePorRevisar()
    {
        return view('backend.admin.ticket.completados.vistacompletadoticket');
    }


    public function tablaTicketPendientePorRevisar(Request $request)
    {
        $unidades = Unidad::pluck('nombre', 'id');
        $usuarios = Administrador::pluck('nombre', 'id');
        $niveles = [1 => 'Ordinario', 2 => 'Relevante', 3 => 'Crítico'];

        $arrayBitacoraIncidencias = BitacorasIncidencias::whereIn('estado', [0, 1]) // PENDIENTE Y EN PROCESO
            ->orderBy('fecha_registro', 'ASC')
            ->get()
            ->map(function ($item) use ($unidades, $usuarios, $niveles) {
                // la unidad viene en el ticket (los públicos no tienen usuario)
                $item->nombreUnidad = $unidades[$item->id_unidad] ?? '';
                $item->nombreEnProceso = $usuarios[$item->id_usuario_enproceso] ?? '';

                $registro = Carbon::parse($item->fecha_registro ?? $item->fecha, 'America/El_Salvador');
                $item->fechaFormat = $registro->format('d/m/Y h:i A');
                $item->haceCuanto = $registro->locale('es')->diffForHumans();
                $item->ordenFecha = $registro->timestamp;

                $item->nivelFormat = $niveles[$item->nivel] ?? '';
                $item->urlDocumento = $item->documento ? asset('storage/archivos/' . $item->documento) : null;

                return $item;
            });

        return view('backend.admin.ticket.completados.tablacompletadoticket', compact('arrayBitacoraIncidencias'));
    }


    public function revisadoTicketCompletado(Request $request)
    {
        $regla = array(
            'id' => 'required|exists:bitacoras_incidencias,id',
            'fecha' => 'required|date',
            'nivel' => 'required|in:1,2,3',
            'tipo' => 'nullable|string|max:3000',
            'sistema' => 'nullable|string|max:3000',
            'medida' => 'nullable|string|max:3000',
            'observacion' => 'nullable|string|max:3000',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            BitacorasIncidencias::where('id', $request->id)->update([
                'fecha' => $request->fecha,
                'tipo_incidente' => $request->tipo,
                'sistema_afectado' => $request->sistema,
                'nivel' => $request->nivel,
                'medida_correctivas' => $request->medida,
                'observaciones' => $request->observacion,
            ]);

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }


    public function completarRevisionTicket(Request $request)
    {
        $regla = array(
            'id' => 'required',
            'estado' => 'required|in:1,2',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            $idusuario = Auth::id();

            // Solo avanza un paso: Pendiente -> En proceso -> Completado
            $actual = BitacorasIncidencias::where('id', $request->id)->value('estado');
            if ($actual === null || (int) $actual !== (int) $request->estado - 1) {
                DB::rollback();
                return ['success' => 2];
            }

            if($request->estado == 1){ // EN PROCESO
                BitacorasIncidencias::where('id', $request->id)->update([
                    'fecha_enproceso' => Carbon::now('America/El_Salvador'),
                    'id_usuario_enproceso' => $idusuario,
                ]);
            }

            BitacorasIncidencias::where('id', $request->id)->update([
                'estado' => $request->estado,
            ]);

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }






}
