<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermisoController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    private function getTemaPredeterminado(){
        return Auth::guard('admin')->user()->tema;
    }


    public function index(){
        $roles = Role::all()->pluck('name', 'id');

        return view('backend.admin.rolesypermisos.permisos', compact('roles'));
    }

    /** Tablas donde queda registrado lo que hizo un usuario: [tabla, columna]. */
    private const REGISTROS_USUARIO = [
        ['bitacoras_acceso', 'id_usuario'],
        ['bitacoras_mantenimiento', 'id_usuario'],
        ['bitacoras_soporte', 'id_usuario'],
        ['bitacoras_incidencias', 'id_usuario'],
        ['bitacoras_incidencias', 'id_usuario_enproceso'],
    ];

    /** Cuántos registros tiene cada usuario, por id. */
    private function registrosPorUsuario(?array $ids = null): array
    {
        $total = [];
        foreach (self::REGISTROS_USUARIO as [$tabla, $columna]) {
            DB::table($tabla)
                ->whereNotNull($columna)
                ->when($ids !== null, fn ($q) => $q->whereIn($columna, $ids))
                ->groupBy($columna)
                ->selectRaw("$columna as id, count(*) as n")
                ->get()
                ->each(function ($f) use (&$total) { $total[$f->id] = ($total[$f->id] ?? 0) + $f->n; });
        }
        return $total;
    }

    public function tablaUsuarios(){
        $registros = $this->registrosPorUsuario();
        $idActual = Auth::id();

        $usuarios = Administrador::with('roles')->orderBy('id', 'ASC')->get()
            ->each(function ($u) use ($registros, $idActual) {
                $u->registros = $registros[$u->id] ?? 0;
                $u->esActual = $u->id === $idActual;
            });

        $roles = Role::all()->pluck('name', 'id');

        return view('backend.admin.rolesypermisos.tabla.tablapermisos', compact('usuarios', 'roles'));
    }

    public function nuevoUsuario(Request $request){

        // Verificar usuario duplicado
        if (Administrador::where('usuario', $request->usuario)->exists()) {
            return ['success' => 1];
        }

        // Correo opcional (sirve para recuperar la contraseña), único entre usuarios
        $email = $this->correo($request);
        if ($email === false) {
            return ['success' => 0];
        }
        if ($email !== null && Administrador::where('email', $email)->exists()) {
            return ['success' => 5];
        }

        // Convertir ID de rol a nombre de rol
        $role = Role::where('id', $request->rol)
            ->where('guard_name', 'admin')
            ->first();

        if (!$role) {
            return ['success' => 4, 'msg' => 'El rol no existe para guard admin'];
        }

        // 1️⃣ Crear usuario SIN rol todavía
        $u = new Administrador();
        $u->nombre   = $request->nombre;
        $u->usuario  = $request->usuario;
        $u->email    = $email;
        $u->password = bcrypt($request->password);
        $u->activo   = 1;

        if ($u->save()) {

            // 2️⃣ Asignar rol DESPUÉS de guardar
            $u->assignRole($role->name);

            return ['success' => 2];
        }

        return ['success' => 3];
    }

    public function infoUsuario(Request $request){
        if($info = Administrador::where('id', $request->id)->first()){

            $roles = Role::all()->pluck('name', 'id');

            $idrol = $info->roles->pluck('id');

            return ['success' => 1,
                'info' => $info,
                'roles' => $roles,
                'idrol' => $idrol,
                ];

        }else{
            return ['success' => 2];
        }
    }

    /** Solo se borra un usuario que no ha registrado nada y que no es quien tiene la sesión. */
    public function borrarUsuario(Request $request){
        $usuario = Administrador::find($request->id);

        if (!$usuario) {
            return ['success' => 0];
        }
        if ($usuario->id === Auth::id()) {
            return ['success' => 3];
        }
        if (($this->registrosPorUsuario([$usuario->id])[$usuario->id] ?? 0) > 0) {
            return ['success' => 2];
        }

        $usuario->syncRoles([]);
        $usuario->syncPermissions([]);
        $usuario->delete();

        return ['success' => 1];
    }

    public function editarUsuario(Request $request){

        if(Administrador::where('id', $request->id)->first()){

            if(Administrador::where('usuario', $request->usuario)
                ->where('id', '!=', $request->id)->first()){
                return ['success' => 1];
            }

            $email = $this->correo($request);
            if ($email === false) {
                return ['success' => 0];
            }
            if ($email !== null && Administrador::where('email', $email)
                ->where('id', '!=', $request->id)->exists()) {
                return ['success' => 5];
            }

            $usuario = Administrador::find($request->id);
            $usuario->email = $email;
            $usuario->nombre = $request->nombre;
            $usuario->usuario = $request->usuario;

            if($request->password != null){
                $usuario->password = bcrypt($request->password);
            }

            try {
                $role = Role::findById((int) $request->rol, 'admin'); // <= guard explícito
                $usuario->syncRoles([$role]); // reemplaza roles anteriores
            } catch (RoleDoesNotExist $e) {
                return ['success' => 4, 'message' => 'El rol no existe para el guard admin'];
            }

            $usuario->save();

            return ['success' => 2];
        }else{
            return ['success' => 3];
        }
    }

    public function nuevoRol(Request $request){

        $regla = array(
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){return ['success' => 0];}

        // verificar si existe el rol
        if(Role::where('name', $request->nombre)->first()){
            return ['success' => 1];
        }

        Role::create(['name' => $request->nombre]);

        return ['success' => 2];
    }


    public function nuevoPermisoExtra(Request $request){

        // verificar si existe el permiso
        if(Permission::where('name', $request->nombre)->first()){
            return ['success' => 1];
        }

        Permission::create(['name' => $request->nombre, 'description' => $request->descripcion]);

        return ['success' => 2];
    }

    public function borrarPermisoGlobal(Request $request){

        // buscamos el permiso el cual queremos eliminar
        Permission::findById($request->idpermiso)->delete();

        return ['success' => 1];
    }

    /** Correo normalizado: null si viene vacío, false si no es válido. */
    private function correo(Request $request): string|null|false
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        if ($email === '') {
            return null;
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 150 ? $email : false;
    }
}
