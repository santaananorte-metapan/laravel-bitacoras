<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Models\BitacorasAcceso;
use App\Models\BitacorasIncidencias;
use App\Models\BitacorasMantenimiento;
use App\Models\BitacorasSoporte;
use App\Models\TipoAcceso;
use App\Models\Unidad;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BitacorasController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function registroNovedadesAcceso()
    {
        $arrayTipoAcceso = TipoAcceso::orderBy('id', 'ASC')->get();
        $fechaHora = Carbon::now('America/El_Salvador')->format('Y-m-d\TH:i');

        return view('backend.admin.novedadesyacceso.vistaregistronovedadesyacceso', compact('fechaHora', 'arrayTipoAcceso'));
    }

    public function guardarNovedadesAcceso(Request $request)
    {
        $regla = array(
            'fecha' => 'required|date',
            'acceso' => 'required|exists:tipo_acceso,id',
            'novedades' => 'nullable|string|max:2000',
            'equipo' => 'nullable|string|max:2000',
            'observacion' => 'nullable|string|max:2000',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            $userId  = auth()->id();
            $fechaActual = Carbon::now('America/El_Salvador');

            $dato = new BitacorasAcceso();
            $dato->id_usuario = $userId;
            $dato->fecha = $request->fecha;
            $dato->fecha_registro = $fechaActual;
            $dato->id_acceso = $request->acceso;
            $dato->novedad = trim((string) $request->novedades) ?: null;
            $dato->equipo_involucrado = trim((string) $request->equipo) ?: null;
            $dato->observaciones = trim((string) $request->observacion) ?: null;
            $dato->save();

            DB::commit();

            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }


    // --------------------------------------------------------------------------------------------

    // ============ BITACORA DE NOVEDADES Y ACCESO ===================
    public function indexBitacoraNovedadesAcceso()
    {
        $idusuario = Auth::id();
        $infoUsuario = Administrador::where('id', $idusuario)->first();

        $arrayUsuarios = $this->usuariosFiltro();
        $arrayTipoAcceso = DB::table('tipo_acceso')->orderBy('id', 'desc')->get();

        return view('backend.admin.novedadesyacceso.todos.vistanovedadesyacceso', compact('infoUsuario', 'arrayUsuarios', 'arrayTipoAcceso'));
    }

    public function tablaBitacoraNovedadesAcceso(Request $request)
    {
        $usuarios = Administrador::pluck('nombre', 'id');

        $arrayBitacoraNovedadesAcceso = BitacorasAcceso::orderBy('fecha', 'ASC')
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->when($request->filled('usuario'), fn ($q) => $q->where('id_usuario', $request->usuario))
            ->when($request->filled('acceso'), fn ($q) => $q->where('id_acceso', $request->acceso))
            ->get()
            ->map(function ($item) use ($usuarios) {
                $item->fechaFormat = Carbon::parse($item->fecha)->format('d/m/Y h:i A');
                $item->nombreAcceso = $item->id_acceso == 1 ? 'Salida' : 'Entrada';
                $item->nombreUsuario = $usuarios[$item->id_usuario] ?? '';

                return $item;
            });

        return view('backend.admin.novedadesyacceso.todos.tablanovedadesyacceso', compact('arrayBitacoraNovedadesAcceso'));
    }


    public function informacionNovedadesAcceso(Request $request)
    {
        $regla = array(
            'id' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $info = BitacorasAcceso::where('id', $request->id)->first();

        $arrayTipoAcceso = TipoAcceso::orderBy('id', 'ASC')->get();

        return ['success' => 1, 'info' => $info, 'arrayTipoAcceso' => $arrayTipoAcceso];
    }


    public function actualizarNovedadesAcceso(Request $request)
    {
        $regla = array(
            'id' => 'required',
            'fecha' => 'required',
            'acceso' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            BitacorasAcceso::where('id', $request->id)->update([
                'fecha' => $request->fecha,
                'id_acceso' => $request->acceso,
                'novedad' => $request->novedades,
                'equipo_involucrado' => $request->equipo,
                'observaciones' => $request->observacion
            ]);

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }




    // ============ BITACORA DE MANTENIMIENTO  ===================
    public function registroBitacoraMantenimiento()
    {
        $fechaHora = Carbon::now('America/El_Salvador')->format('Y-m-d');
        return view('backend.admin.mantenimiento.vistaregistromantenimiento', compact( 'fechaHora'));
    }

    /** Texto sin espacios de más; vacío queda como null. */
    private function texto($valor): ?string
    {
        $valor = trim((string) $valor);
        return $valor === '' ? null : $valor;
    }

    public function guardarMantenimiento(Request $request)
    {
        $regla = array(
            'fecha' => 'required|date',
            'mantenimiento' => 'required|in:1,2,3',
            'proximo' => 'nullable|date|after_or_equal:fecha',
            'equipo' => 'nullable|string|max:2000',
            'descripcion' => 'nullable|string|max:3000',
            'observacion' => 'nullable|string|max:3000',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            $userId  = auth()->id();
            $fechaActual = Carbon::now('America/El_Salvador');

            $dato = new BitacorasMantenimiento();
            $dato->id_usuario = $userId;
            $dato->fecha = $request->fecha;
            $dato->fecha_registro = $fechaActual;
            $dato->equipo = $this->texto($request->equipo);
            $dato->tipo_mantenimiento = $request->mantenimiento;
            $dato->descripcion = $this->texto($request->descripcion);
            $dato->proximo_mantenimiento = $request->proximo ?: null;
            $dato->observaciones = $this->texto($request->observacion);
            $dato->save();

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }


    public function indexBitacoraMantenimiento()
    {
        $idusuario = Auth::id();
        $infoUsuario = Administrador::where('id', $idusuario)->first();

        $arrayUsuarios = $this->usuariosFiltro();

        return view('backend.admin.mantenimiento.todos.vistamantenimiento', compact('infoUsuario', 'arrayUsuarios'));
    }


    public function tablaBitacoraMantenimiento(Request $request)
    {
        $query = BitacorasMantenimiento::orderBy('fecha', 'ASC');

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        if ($request->filled('tipo_mantenimiento')) {
            $query->where('tipo_mantenimiento', $request->tipo_mantenimiento);
        }

        if ($request->filled('usuario')) {
            $query->where('id_usuario', $request->usuario);
        }

        $arrayBitacoraMantenimiento = $query->get()->map(function ($item) {

            $item->fechaFormat = Carbon::parse($item->fecha)->format('d/m/Y');

            $item->fechaProximo = $item->proximo_mantenimiento
                ? Carbon::parse($item->proximo_mantenimiento)->format('d/m/Y')
                : '';

            $tipos = ['1' => 'Actualización', '2' => 'Preventivo', '3' => 'Correctivo'];
            $item->estadoFormat = $tipos[$item->tipo_mantenimiento] ?? 'Desconocido';

            $infoUsuario = Administrador::where('id', $item->id_usuario)->first();
            $item->nombreUsuario = $infoUsuario->nombre;

            return $item;
        });

        return view('backend.admin.mantenimiento.todos.tablamantenimiento', compact('arrayBitacoraMantenimiento'));
    }


    public function informacionMantenimiento(Request $request)
    {
        $regla = array(
            'id' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        $info = BitacorasMantenimiento::where('id', $request->id)->first();

        return ['success' => 1, 'info' => $info];
    }


    public function actualizarMantenimiento(Request $request)
    {
        $regla = array(
            'id' => 'required',
            'fecha' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            BitacorasMantenimiento::where('id', $request->id)->update([
                'fecha' => $request->fecha,
                'equipo' => $request->equipo,
                'tipo_mantenimiento' => $request->mantenimiento,
                'descripcion' => $request->descripcion,
                'proximo_mantenimiento' => $request->proximo,
                'observaciones' => $request->observacion
            ]);

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }




// =============================== INCIDENCIAS ========================================

    public function registroBitacoraIncidencias()
    {
        $fechaHora = Carbon::now('America/El_Salvador')->format('Y-m-d');
        return view('backend.admin.incidencias.vistaregistroincidencias', compact('fechaHora'));
    }


    public function guardarIncidencias(Request $request)
    {
        $regla = array(
            'fecha' => 'required|date',
            'nivel' => 'required|in:1,2,3',
            'tipo' => 'required|string|max:3000',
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

            $userId  = auth()->id();
            $fechaActual = Carbon::now('America/El_Salvador');

            $dato = new BitacorasIncidencias();
            $dato->id_usuario = $userId;
            $dato->fecha_registro = $fechaActual;
            $dato->fecha = $request->fecha;
            $dato->tipo_incidente = $this->texto($request->tipo);
            $dato->sistema_afectado = $this->texto($request->sistema);
            $dato->nivel = $request->nivel; // criticos, relevantes, ordinarios
            $dato->medida_correctivas = $this->texto($request->medida);
            $dato->observaciones = $this->texto($request->observacion);
            $dato->estado = 2; // REGISTRADO MANUAL - COMPLETADO
            $dato->save();

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }


    //****************


    public function indexBitacoraIncidencias()
    {
        $idusuario = Auth::id();
        $infoUsuario = Administrador::where('id', $idusuario)->first();

        $arrayUnidades = Unidad::orderBy('nombre')->get(['id', 'nombre']);
        $arrayUsuarios = $this->usuariosFiltro();

        return view('backend.admin.incidencias.todos.vistaincidencias', compact('infoUsuario', 'arrayUnidades', 'arrayUsuarios'));
    }

    public function tablaBitacoraIncidencias(Request $request)
    {
        $usuarios = Administrador::pluck('nombre', 'id');
        $unidades = Unidad::pluck('nombre', 'id');
        $estados = [0 => 'Pendiente', 1 => 'En proceso', 2 => 'Completado'];

        $arrayBitacoraIncidencias = BitacorasIncidencias::query()
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('unidad'), fn ($q) => $q->where('id_unidad', $request->unidad))
            ->when($request->filled('nivel'), fn ($q) => $q->where('nivel', $request->nivel))
            ->when($request->filled('usuario'), fn ($q) => $this->filtroAtendio($q, $request->usuario))
            ->orderBy('fecha', 'ASC')
            ->orderBy('fecha_registro', 'ASC')
            ->get()
            ->map(function ($item) use ($usuarios, $unidades, $estados) {
                $item->fechaFormat = Carbon::parse($item->fecha)->format('d/m/Y');
                // hora en que se registró; ordena por la fecha del registro y luego por esa hora
                $registro = $item->fecha_registro ? Carbon::parse($item->fecha_registro) : null;
                $item->horaFormat = $registro ? $registro->format('h:i A') : '';
                $item->ordenFecha = Carbon::parse($item->fecha)->setTime(
                    $registro ? $registro->hour : 0, $registro ? $registro->minute : 0, $registro ? $registro->second : 0
                )->timestamp;
                $item->nombreUnidad = $unidades[$item->id_unidad] ?? '';
                // foto o documento que adjuntó quien creó el ticket
                $item->urlDocumento = $item->documento ? asset('storage/archivos/' . $item->documento) : null;
                $item->estadoFormat = $estados[$item->estado] ?? '';
                // quien lo atendió (lo tomó en "Incidencias por revisar")
                // (el nombre que escribió quien creó el ticket va en su propia columna "Usuario")
                $item->nombreUsuario = $usuarios[$item->id_usuario_enproceso]
                    ?? $usuarios[$item->id_usuario]
                    ?? '';

                return $item;
            });

        return view('backend.admin.incidencias.todos.tablaincidencias', compact('arrayBitacoraIncidencias'));
    }


    public function informacionIncidencias(Request $request)
    {
        $regla = array(
            'id' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $info = BitacorasIncidencias::where('id', $request->id)->first();

        if (!$info) {
            return ['success' => 0];
        }

        // nombre de quien lo atendió, por si no aparece en la lista del modal (p. ej. un administrador)
        $nombreAtendio = Administrador::where('id', $info->id_usuario_enproceso ?: $info->id_usuario)->value('nombre');

        $urlDocumento = $info->documento ? asset('storage/archivos/' . $info->documento) : null;

        return ['success' => 1, 'info' => $info, 'nombreAtendio' => $nombreAtendio, 'urlDocumento' => $urlDocumento];
    }


    public function actualizarIncidencias(Request $request)
    {
        $regla = array(
            'id' => 'required',
            'fecha' => 'required',
            'hora' => 'required|date_format:H:i',
            'estado' => 'required|in:0,1,2',
            'unidad' => 'required|exists:unidad,id',
            'atendio' => 'nullable|required_unless:estado,0|exists:administrador,id',
            'solicitante' => 'nullable|string|max:100',
            'rustdesk' => 'nullable|string|max:30',
            'documento' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'quitar_documento' => 'nullable|in:0,1',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $actual = BitacorasIncidencias::where('id', $request->id)->first();
        if (!$actual) {
            return ['success' => 0];
        }

        // adjunto: se reemplaza si suben otro, se quita si lo piden, si no se conserva
        $documento = $actual->documento;
        $nuevoArchivo = null;
        if ($request->hasFile('documento') && $request->file('documento')->isValid()) {
            $nuevoArchivo = Str::random(15) . '_' . Carbon::now('America/El_Salvador')->format('YmdHis') . '.'
                . strtolower($request->file('documento')->getClientOriginalExtension());
            Storage::disk('archivos')->putFileAs('', $request->file('documento'), $nuevoArchivo);
            $documento = $nuevoArchivo;
        } elseif ($request->quitar_documento === '1') {
            $documento = null;
        }

        DB::beginTransaction();

        try {
            $estado = (int) $request->estado;
            // pendiente = nadie lo atiende; si cambia quién lo atiende se reinicia la fecha en que lo tomó
            $atendio = $estado === 0 ? null : (int) $request->atendio;
            $fechaEnProceso = $atendio === null ? null
                : ((int) $actual->id_usuario_enproceso === $atendio && $actual->fecha_enproceso
                    ? $actual->fecha_enproceso
                    : Carbon::now('America/El_Salvador'));

            BitacorasIncidencias::where('id', $request->id)->update([
                'estado' => $estado,
                'id_usuario_enproceso' => $atendio,
                'fecha_enproceso' => $fechaEnProceso,
                'id_unidad' => $request->unidad,
                'nombre_solicitante' => trim((string) $request->solicitante) ?: null,
                'rustdesk_id' => trim((string) $request->rustdesk) ?: null,
                'fecha' => $request->fecha,
                // la hora que se muestra en el listado es la de fecha_registro
                'fecha_registro' => Carbon::parse($request->fecha)->format('Y-m-d') . ' ' . $request->hora . ':00',
                'tipo_incidente' => $request->tipo,
                'sistema_afectado' => $request->sistema,
                'nivel' => $request->nivel,
                'medida_correctivas' => $request->medida,
                'observaciones' => $request->observacion,
                'documento' => $documento,
            ]);

            DB::commit();

            // el archivo anterior se borra solo cuando el cambio ya quedó guardado
            if ($actual->documento && $actual->documento !== $documento) {
                Storage::disk('archivos')->delete($actual->documento);
            }
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            if ($nuevoArchivo) {
                Storage::disk('archivos')->delete($nuevoArchivo);
            }
            return ['success' => 99];
        }
    }

    /** Borra la incidencia y su archivo adjunto (si lo tiene). */
    public function borrarIncidencias(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required']);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $incidencia = BitacorasIncidencias::where('id', $request->id)->first();

        if (!$incidencia) {
            return ['success' => 0];
        }

        try {
            $documento = $incidencia->documento;
            $incidencia->delete();

            if ($documento && Storage::disk('archivos')->exists($documento)) {
                Storage::disk('archivos')->delete($documento);
            }

            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            return ['success' => 99];
        }
    }



// ============ BITACORA DE SOPORTE  ===================
    public function registroBitacoraSoporte()
    {
        $arrayUnidad = Unidad::orderBy('nombre', 'ASC')->get();
        $fechaHora = Carbon::now('America/El_Salvador')->format('Y-m-d');

        return view('backend.admin.soporte.vistaregistrosoporte', compact( 'fechaHora', 'arrayUnidad'));
    }

    public function guardarSoporte(Request $request)
    {
        $regla = array(
            'fecha' => 'required|date',
            'unidad' => 'required|exists:unidad,id',
            'estado' => 'required|in:1,2',
            'descripcion' => 'required|string|max:3000',
            'solucion' => 'nullable|string|max:3000',
            'observacion' => 'nullable|string|max:3000',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {
            $userId  = auth()->id();
            $fechaActual = Carbon::now('America/El_Salvador');

            $dato = new BitacorasSoporte;
            $dato->id_unidad = $request->unidad;
            $dato->id_usuario = $userId;
            $dato->fecha = $request->fecha;
            $dato->fecha_registro = $fechaActual;
            $dato->solucion = $this->texto($request->solucion);
            $dato->estado = $request->estado;
            $dato->descripcion = $this->texto($request->descripcion);
            $dato->observaciones = $this->texto($request->observacion);
            $dato->save();

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }



    public function indexBitacoraSoporte()
    {
        $idusuario = Auth::id();
        $infoUsuario = Administrador::where('id', $idusuario)->first();
        $arrayUnidades = Unidad::orderBy('nombre', 'ASC')->get();
        $arrayUsuarios = $this->usuariosFiltro();

        return view('backend.admin.soporte.todos.vistasoporte', compact('infoUsuario', 'arrayUnidades', 'arrayUsuarios'));
    }

    public function tablaBitacoraSoporte(Request $request)
    {
        $query = BitacorasSoporte::orderBy('fecha', 'ASC');

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        if ($request->filled('unidad')) {
            $query->where('id_unidad', $request->unidad);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('usuario')) {
            $query->where('id_usuario', $request->usuario);
        }

        $arrayBitacoraSoporte = $query->get()->map(function ($item) {
            $item->fechaFormat = Carbon::parse($item->fecha)->format('d/m/Y');

            $infoUnidad = Unidad::where('id', $item->id_unidad)->first();
            $item->nombreUnidad = $infoUnidad->nombre;

            $item->estadoFormat = $item->estado == 1 ? 'Pendiente' : 'Solucionado';

            $infoUsuario = Administrador::where('id', $item->id_usuario)->first();
            $item->nombreUsuario = $infoUsuario->nombre;

            return $item;
        });

        return view('backend.admin.soporte.todos.tablasoporte', compact('arrayBitacoraSoporte'));
    }


    public function informacionSoporte(Request $request)
    {
        $regla = array(
            'id' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $info = BitacorasSoporte::where('id', $request->id)->first();

        $arrayUnidad = Unidad::orderBy('nombre', 'ASC')->get();

        return ['success' => 1, 'info' => $info, 'arrayUnidad' => $arrayUnidad];
    }


    public function actualizarSoporte(Request $request)
    {
        $regla = array(
            'id' => 'required',
            'fecha' => 'required',
            'unidad' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }
        DB::beginTransaction();

        try {

            BitacorasSoporte::where('id', $request->id)->update([
                'id_unidad' => $request->unidad,
                'fecha' => $request->fecha,
                'descripcion' => $request->descripcion,
                'solucion' => $request->solucion,
                'estado' => $request->estado,
                'observaciones' => $request->observacion
            ]);

            DB::commit();
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }



    //***************************************************************
    // REPORTE PDF DE CADA LISTADO (usa los mismos filtros de la pantalla)
    //***************************************************************

    private const REPORTES = [
        'acceso' => [
            'encabezado' => 'Bitácora de Acceso y Novedades',
            'codigo' => 'TECN-001-BITA',
            'titulo' => 'BITÁCORA DE ACCESO Y NOVEDADES',
        ],
        'mantenimiento' => [
            'encabezado' => 'Bitácora de Mantenimiento de Servidores y Sistemas',
            'codigo' => 'TECN-003-BITA',
            'titulo' => 'BITÁCORA DE MANTENIMIENTO DE SERVIDORES Y SISTEMAS',
        ],
        'soporte' => [
            'encabezado' => 'Bitácora de Soporte Técnico',
            'codigo' => 'TECN-002-BITA',
            'titulo' => 'BITÁCORA DE SOPORTE TÉCNICO',
        ],
        'incidencias' => [
            'encabezado' => 'Registro de Incidencias de Ciber Seguridad',
            'codigo' => 'TECT-004-BITA',
            'titulo' => 'BITÁCORA DE INCIDENCIAS DE CIBER SEGURIDAD',
        ],
    ];

    public function reportePdf(Request $request, string $tipo)
    {
        abort_unless(isset(self::REPORTES[$tipo]), 404);

        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date',
        ]);

        $desde = $request->desde;
        $hasta = $request->hasta;
        $porFecha = function ($q) use ($desde, $hasta) {
            $q->when($desde, fn ($q) => $q->whereDate('b.fecha', '>=', $desde))
              ->when($hasta, fn ($q) => $q->whereDate('b.fecha', '<=', $hasta));
        };

        switch ($tipo) {
            case 'acceso':
                $registros = DB::table('bitacoras_acceso as b')
                    ->leftJoin('administrador as a', 'a.id', '=', 'b.id_usuario')
                    ->leftJoin('tipo_acceso as t', 't.id', '=', 'b.id_acceso')
                    ->tap($porFecha)
                    ->when($request->filled('usuario'), fn ($q) => $q->where('b.id_usuario', $request->usuario))
                    ->when($request->filled('acceso'), fn ($q) => $q->where('b.id_acceso', $request->acceso))
                    ->select('b.fecha', 'a.nombre as usuario', 't.nombre as tipo_acceso',
                        'b.novedad', 'b.equipo_involucrado', 'b.observaciones')
                    ->orderBy('b.fecha')->get();
                $columnas = ['FECHA', 'HORA', 'OPERADOR', 'TIPO DE ACCESO', 'NOVEDAD', 'EQUIPO INVOLUCRADO', 'OBSERVACIONES', 'FIRMA'];
                $fila = fn ($r) => [
                    $this->fechaDMY($r->fecha), $this->fechaHora($r->fecha), $r->usuario, $r->tipo_acceso,
                    $r->novedad, $r->equipo_involucrado, $r->observaciones, '',
                ];
                break;

            case 'mantenimiento':
                $registros = DB::table('bitacoras_mantenimiento as b')
                    ->leftJoin('administrador as a', 'a.id', '=', 'b.id_usuario')
                    ->tap($porFecha)
                    ->when($request->filled('tipo_mantenimiento'), fn ($q) => $q->where('b.tipo_mantenimiento', $request->tipo_mantenimiento))
                    ->when($request->filled('usuario'), fn ($q) => $q->where('b.id_usuario', $request->usuario))
                    ->select('b.fecha', 'a.nombre as usuario', 'b.equipo', 'b.tipo_mantenimiento',
                        'b.descripcion', 'b.proximo_mantenimiento', 'b.observaciones')
                    ->orderBy('b.fecha')->get();
                $columnas = ['FECHA', 'EQUIPO', 'TIPO MTTO', 'DESCRIPCIÓN', 'TÉCNICO', 'PRÓXIMO MTTO', 'OBSERVACIONES'];
                $fila = fn ($r) => [
                    $this->fechaDMY($r->fecha), $r->equipo, $this->estadoMantenimientoTexto($r->tipo_mantenimiento),
                    $r->descripcion, $r->usuario, $this->fechaDMY($r->proximo_mantenimiento), $r->observaciones,
                ];
                break;

            case 'soporte':
                $registros = DB::table('bitacoras_soporte as b')
                    ->leftJoin('administrador as a', 'a.id', '=', 'b.id_usuario')
                    ->leftJoin('unidad as u', 'u.id', '=', 'b.id_unidad')
                    ->tap($porFecha)
                    ->when($request->filled('unidad'), fn ($q) => $q->where('b.id_unidad', $request->unidad))
                    ->when($request->filled('estado'), fn ($q) => $q->where('b.estado', $request->estado))
                    ->when($request->filled('usuario'), fn ($q) => $q->where('b.id_usuario', $request->usuario))
                    ->select('b.fecha', 'a.nombre as usuario', 'u.nombre as unidad', 'b.descripcion',
                        'b.solucion', 'b.estado', 'b.observaciones')
                    ->orderBy('b.fecha')->get();
                $columnas = ['No.', 'FECHA', 'UNIDAD', 'DESCRIPCIÓN', 'TÉCNICO', 'SOLUCIÓN', 'ESTADO', 'OBSERVACIONES'];
                $numero = 0;
                $fila = function ($r) use (&$numero) {
                    $numero++;
                    return [$numero, $this->fechaDMY($r->fecha), $r->unidad, $r->descripcion, $r->usuario,
                        $r->solucion, $this->estadoSoporteTexto($r->estado), $r->observaciones];
                };
                break;

            default: // incidencias
                $registros = DB::table('bitacoras_incidencias as b')
                    ->leftJoin('administrador as a', 'a.id', '=', 'b.id_usuario')
                    ->leftJoin('administrador as p', 'p.id', '=', 'b.id_usuario_enproceso')
                    ->leftJoin('unidad as u', 'u.id', '=', 'b.id_unidad')
                    ->tap($porFecha)
                    ->when($request->filled('estado'), fn ($q) => $q->where('b.estado', $request->estado))
                    ->when($request->filled('unidad'), fn ($q) => $q->where('b.id_unidad', $request->unidad))
                    ->when($request->filled('nivel'), fn ($q) => $q->where('b.nivel', $request->nivel))
                    ->when($request->filled('usuario'), fn ($q) => $this->filtroAtendio($q, $request->usuario, 'b.'))
                    ->select('b.fecha', 'u.nombre as unidad', 'b.estado', 'b.nombre_solicitante',
                        DB::raw('COALESCE(p.nombre, a.nombre) as usuario'),
                        'b.tipo_incidente', 'b.sistema_afectado', 'b.nivel', 'b.medida_correctivas', 'b.observaciones')
                    ->orderBy('b.fecha')->get();
                $columnas = ['FECHA', 'UNIDAD', 'USUARIO', 'TIPO DE INCIDENTE', 'SISTEMA AFECTADO', 'NIVEL', 'ESTADO', 'RESPONSABLE', 'MEDIDAS CORRECTIVAS', 'OBSERVACIONES'];
                $fila = fn ($r) => [
                    $this->fechaDMY($r->fecha), $r->unidad, $r->nombre_solicitante, $r->tipo_incidente, $r->sistema_afectado,
                    $this->estadoIncidenciasTexto($r->nivel), $this->estadoTicketTexto($r->estado), $r->usuario,
                    $r->medida_correctivas, $r->observaciones,
                ];
        }

        $info = self::REPORTES[$tipo];

        $periodo = match (true) {
            $desde && $hasta => 'Del ' . $this->fechaDMY($desde) . ' al ' . $this->fechaDMY($hasta),
            (bool) $desde => 'Desde el ' . $this->fechaDMY($desde),
            (bool) $hasta => 'Hasta el ' . $this->fechaDMY($hasta),
            default => 'Todos los registros',
        };

        $mpdf = new \Mpdf\Mpdf([
            'tempDir' => sys_get_temp_dir(),
            'format' => 'LETTER',
            'orientation' => 'L',
        ]);
        $mpdf->SetTitle($info['encabezado']);
        $mpdf->showImageErrors = false;

        $logoalcaldia = public_path('images/gobiernologo.jpg');

        $html = "
           <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif;'>
            <tr>
                <td style='width:25%; border:0.8px solid #000; padding:6px 8px;'>
                    <table width='100%'>
                        <tr>
                            <td style='width:30%; text-align:left;'>
                                <img src='{$logoalcaldia}' style='height:38px'>
                            </td>
                            <td style='width:70%; text-align:left; color:#104e8c; font-size:13px; font-weight:bold; line-height:1.3;'>
                                SANTA ANA NORTE<br>EL SALVADOR
                            </td>
                        </tr>
                    </table>
                </td>
                <td style='width:50%; border-top:0.8px solid #000; border-bottom:0.8px solid #000; padding:6px 8px; text-align:center; font-size:15px; font-weight:bold;'>
                    {$info['encabezado']}
                </td>
                <td style='width:25%; border:0.8px solid #000; padding:0; vertical-align:top;'>
                    <table width='100%' style='font-size:10px;'>
                        <tr>
                            <td width='40%' style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Código:</strong></td>
                            <td width='60%' style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>{$info['codigo']}</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Versión:</strong></td>
                            <td style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>000</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; padding:4px 6px;'><strong>Fecha de vigencia:</strong></td>
                            <td style='padding:4px 6px; text-align:center;'>22/10/2025</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <br>
        <p style='text-align:center; font-weight:bold;'>UNIDAD DE TECNOLOGÍAS DE LA INFORMACIÓN <br> {$info['titulo']}</p>
        <p style='text-align:center; font-size:10px; margin-top:0;'>" . e($periodo) . " &nbsp;·&nbsp; " . $registros->count() . " registros</p>";

        $html .= "<table width='100%' style='border-collapse:collapse; font-size:10px;' border='1' cellpadding='4'>";
        $html .= "<tr style='background:#f0f0f0; font-weight:bold;'>";
        foreach ($columnas as $columna) {
            $ancho = $columna === 'FIRMA' ? " style='width:10%'" : '';
            $html .= "<td{$ancho}>{$columna}</td>";
        }
        $html .= '</tr>';

        if ($registros->isEmpty()) {
            $html .= "<tr><td colspan='" . count($columnas) . "' style='text-align:center; padding:12px;'>No hay registros para este período</td></tr>";
        }

        foreach ($registros as $r) {
            $html .= '<tr>';
            foreach ($fila($r) as $valor) {
                // los textos se escapan para que un "<" escrito por el usuario no rompa el PDF
                $html .= "<td style='padding:3px; height:24px;'>" . nl2br(e((string) $valor)) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</table>';

        $mpdf->SetFooter('Generado el ' . date('d/m/Y') . '||Página {PAGENO} de {nbpg}');
        $mpdf->WriteHTML($html);

        $archivo = $tipo . ($desde || $hasta ? '_' . ($desde ?: 'inicio') . '_' . ($hasta ?: 'hoy') : '') . '.pdf';

        return response($mpdf->Output($archivo, \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $archivo . '"',
        ]);
    }


    private function fechaDMY($fecha){
        if(!$fecha) return '';
        return date('d-m-Y', strtotime($fecha));
    }

    private function fechaHora($fecha){
        if(!$fecha) return '';
        return date('h:i A', strtotime($fecha));
    }

    private function estadoSoporteTexto($estado)
    {
        return match ((int)$estado) {
            1 => 'Pendiente',
            2 => 'Solucionado',
            default => '—'
        };
    }

    private function estadoMantenimientoTexto($estado)
    {
        return match ((int)$estado) {
            1 => 'Actualización',
            2 => 'Preventivo',
            3 => 'Correctivo',
            default => '—'
        };
    }


    /** Personal para los filtros de usuario: los administradores no registran bitácoras ni atienden tickets. */
    private function usuariosFiltro()
    {
        return Administrador::whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    /** Quien atendió el ticket: el que lo tomó; en registros viejos sin ese dato, el que lo creó. */
    private function filtroAtendio($query, $idUsuario, string $prefijo = '')
    {
        return $query->where(function ($q) use ($idUsuario, $prefijo) {
            $q->where($prefijo . 'id_usuario_enproceso', $idUsuario)
              ->orWhere(function ($q) use ($idUsuario, $prefijo) {
                  $q->whereNull($prefijo . 'id_usuario_enproceso')->where($prefijo . 'id_usuario', $idUsuario);
              });
        });
    }

    private function estadoTicketTexto($estado)
    {
        return match ((int)$estado) {
            0 => 'Pendiente',
            1 => 'En proceso',
            2 => 'Completado',
            default => '—'
        };
    }

    private function estadoIncidenciasTexto($estado)
    {
        return match ((int)$estado) {
            1 => 'Ordinarios',
            2 => 'Relevantes',
            3 => 'Críticos',
            default => '—'
        };
    }







}
