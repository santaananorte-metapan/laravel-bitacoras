<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaClave;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(){
        $this->middleware('guest', ['except' => ['logout']]);
    }

    public function vistaLoginForm(){
        return view('frontend.login.vistalogin');
    }

    public function login(Request $request){

        $rules = array(
            'usuario' => 'required',
            'password' => 'required',
        );

        $validator = Validator::make($request->all(), $rules);

        if ( $validator->fails()){
            return ['success' => 0];
        }

        // si ya habia iniciado sesion, redireccionar
        if (Auth::check()) {
            return ['success'=> 1, 'ruta'=> route('admin.panel')];
        }

        $credenciales = [
            'usuario'    => $request->input('usuario'),
            'password' => $request->input('password'),
            'activo'   => 1, // un usuario desactivado no puede entrar
        ];

        if (Auth::guard('admin')->attempt($credenciales, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return ['success'=> 1, 'ruta'=> route('admin.panel')];
        }

        return ['success' => 2];
    }

    public function logout(Request $request){
        Auth::guard('admin')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login.admin');
    }

    // ---------------------------------------------------------------- recuperación de contraseña

    public function vistaRecuperar()
    {
        return view('frontend.login.recuperar');
    }

    public function enviarEnlace(Request $request)
    {
        $request->validate(['email' => 'required|email'], [], ['email' => 'correo']);

        $estado = Password::broker('admins')->sendResetLink([
            'email' => mb_strtolower(trim($request->input('email'))),
            'activo' => 1,
        ]);

        if ($estado === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => 'Ya se envió un enlace hace poco. Espere un momento e intente de nuevo.']);
        }

        // Mismo mensaje exista o no el correo, para no revelar qué correos están registrados.
        return response()->json(['success' => 1, 'mensaje' => 'Si el correo está registrado, recibirá un enlace para crear una nueva contraseña. Revise también la carpeta de spam.']);
    }

    public function vistaRestablecer(Request $request, string $token)
    {
        return view('frontend.login.restablecer', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function restablecer(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', ReglaClave::min(8)->max(72)],
            'password_confirmation' => 'required',
        ], [], ['email' => 'correo', 'password' => 'contraseña', 'password_confirmation' => 'confirmación de contraseña']);

        $estado = Password::broker('admins')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Administrador $admin, string $password) {
                $admin->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($admin));
            }
        );

        if ($estado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ya venció. Solicite uno nuevo.']);
        }

        session()->flash('estado', 'Su contraseña fue cambiada. Ya puede iniciar sesión.');

        return response()->json(['success' => 1, 'redirigir' => route('login.admin')]);
    }
}
