<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Unidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConfiguracionController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function indexUnidad()
    {
        return view('backend.admin.configuracion.unidad.vistaunidad');
    }

    /** Listado con cuántos tickets y soportes tiene cada unidad. */
    public function tablaUnidad()
    {
        $arrayUnidades = Unidad::query()
            ->select('unidad.id', 'unidad.nombre')
            ->selectSub(DB::table('bitacoras_incidencias')->whereColumn('id_unidad', 'unidad.id')->selectRaw('count(*)'), 'tickets')
            ->selectSub(DB::table('bitacoras_soporte')->whereColumn('id_unidad', 'unidad.id')->selectRaw('count(*)'), 'soportes')
            ->orderBy('nombre')
            ->get();

        return view('backend.admin.configuracion.unidad.tablaunidad', compact('arrayUnidades'));
    }

    /** Nombre limpio y en mayúsculas, como el resto de unidades. */
    private function nombreUnidad(Request $request): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $request->nombre)), 'UTF-8');
    }

    private function nombreRepetido(string $nombre, $ignorarId = null): bool
    {
        return Unidad::whereRaw('UPPER(nombre) = ?', [$nombre])
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists();
    }

    public function nuevoUnidad(Request $request)
    {
        $nombre = $this->nombreUnidad($request);

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            return ['success' => 0];
        }
        if ($this->nombreRepetido($nombre)) {
            return ['success' => 2];
        }

        try {
            $dato = new Unidad();
            $dato->nombre = $nombre;
            $dato->save();

            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::error('nueva unidad: ' . $e->getMessage());
            return ['success' => 99];
        }
    }

    public function informacionUnidad(Request $request)
    {
        $info = Unidad::where('id', $request->id)->first();

        if (!$info) {
            return ['success' => 0];
        }

        return ['success' => 1, 'info' => $info];
    }

    public function actualizarUnidad(Request $request)
    {
        $nombre = $this->nombreUnidad($request);

        if (!$request->id || $nombre === '' || mb_strlen($nombre) > 100) {
            return ['success' => 0];
        }
        if ($this->nombreRepetido($nombre, $request->id)) {
            return ['success' => 2];
        }

        Unidad::where('id', $request->id)->update(['nombre' => $nombre]);

        return ['success' => 1];
    }

    /** Solo se borra una unidad que no tiene tickets ni soportes. */
    public function borrarUnidad(Request $request)
    {
        $unidad = Unidad::where('id', $request->id)->first();

        if (!$unidad) {
            return ['success' => 0];
        }

        $enUso = DB::table('bitacoras_incidencias')->where('id_unidad', $unidad->id)->exists()
            || DB::table('bitacoras_soporte')->where('id_unidad', $unidad->id)->exists();

        if ($enUso) {
            return ['success' => 2];
        }

        $unidad->delete();

        return ['success' => 1];
    }
}
