<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PerfilController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function indexEditarPerfil(){
        $usuario = auth()->user();

        return view('backend.admin.perfil.vistaperfil', compact('usuario'));
    }

    /** Cambiar la contraseña propia: pide la actual. */
    public function editarUsuario(Request $request){
        $usuario = auth()->user();
        $nueva = (string) $request->password;

        if (!Hash::check((string) $request->actual, $usuario->password)) {
            return ['success' => 2];
        }
        if (mb_strlen($nueva) < 4 || mb_strlen($nueva) > 16 || $nueva !== (string) $request->password_confirmacion) {
            return ['success' => 0];
        }

        Administrador::where('id', $usuario->id)->update(['password' => bcrypt($nueva)]);

        return ['success' => 1];
    }

    /** Cambiar el correo propio (sirve para recuperar la contraseña). Vacío lo quita. */
    public function editarCorreo(Request $request){
        $usuario = auth()->user();
        $email = mb_strtolower(trim((string) $request->email));

        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
            return ['success' => 0];
        }
        if ($email !== '' && Administrador::where('email', $email)->where('id', '!=', $usuario->id)->exists()) {
            return ['success' => 2];
        }

        Administrador::where('id', $usuario->id)->update(['email' => $email === '' ? null : $email]);

        return ['success' => 1, 'email' => $email];
    }
}
