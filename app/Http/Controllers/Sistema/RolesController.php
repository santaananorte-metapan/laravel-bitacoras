<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }


    public function index(){


        return view('backend.admin.rolesypermisos.roles');
    }

    public function tablaRoles(){
        // Con la cantidad de permisos y de usuarios de cada rol
        $roles = Role::withCount(['permissions', 'users'])->orderBy('id')->get();
        return view('backend.admin.rolesypermisos.tabla.tablaroles', compact('roles'));
    }

    public function vistaPermisos($id){
        // rol que se está editando (404 si no existe)
        $rol = Role::where('id', $id)->firstOrFail();

        // todos los permisos que existen, para el selector de "Agregar permiso"
        $permisos = Permission::orderBy('name')->get(['id', 'name', 'description']);

        return view('backend.admin.rolesypermisos.rolespermisos', compact('id', 'rol', 'permisos'));
    }

    public function tablaRolesPermisos($id){
        // permisos asignados al rol
        $permisos = Role::findById($id)->permissions()->orderBy('id')->get(['id', 'name', 'description']);

        return view('backend.admin.rolesypermisos.tabla.tablarolespermisos', compact('permisos'));
    }

    public function borrarPermiso(Request $request){

        // buscamos el Permiso por su ID
        $permission = Permission::findById($request->idpermiso);

        // buscamos el Rol a cual le quitaremos el permiso
        $role = Role::findById($request->idrol);

        // quitamos el permiso al Rol
        $role->revokePermissionTo($permission);

        return ['success' => 1];
    }

    public function agregarPermiso(Request $request){

        // buscamos el Rol a cual le queremos agregar el permiso
        $role = Role::findById($request->idrol);

        // buscamos el permiso el cual queremos agregar
        $permission = Permission::findById($request->idpermiso);

        // asignamos el permiso al Rol
        $role->givePermissionTo($permission);

        return ['success' => 1];
    }

    public function listaTodosPermisos(){
        return view('backend.admin.rolesypermisos.listapermisos');
    }

    public function tablaTodosPermisos(){

        // Con la cantidad de roles que tienen cada permiso
        $permisos = Permission::withCount('roles')->orderBy('id')->get();
        return view('backend.admin.rolesypermisos.tabla.tablalistapermisos', compact('permisos'));
    }

    public function borrarRolGlobal(Request $request){

        // buscar el rol por id
        $role = Role::findById($request->idrol);

        // elimina el rol y todos los permisos asociados
        $role->delete();

        return ['success' => 1];
    }
}
