@extends('frontend.login.layout')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    @if (session('estado'))
        <div class="alert alert-success">{{ session('estado') }}</div>
    @endif

    <h1>Iniciar sesión</h1>
    <p class="hint">Ingrese su usuario y contraseña</p>

    <form onsubmit="event.preventDefault(); login();">
        <div class="field">
            <label for="usuario">Usuario<span class="req">*</span></label>
            <input class="input" id="usuario" maxlength="100" autocomplete="off" type="text" autofocus>
        </div>

        <div class="field">
            <label for="password">Contraseña<span class="req">*</span></label>
            <div class="input-group">
                <input class="input" id="password" maxlength="100" autocomplete="current-password" type="password">
                <button type="button" class="toggle-pass" id="togglePass" aria-label="Mostrar contraseña" onclick="togglePassword()">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn-login" id="btn-login">Iniciar sesión</button>
    </form>
@endsection

@section('enlace')
    <a href="{{ route('password.request') }}">¿Olvidó su contraseña?</a>
    <div class="enlace-soporte">
        <a href="{{ route('ticket.publico') }}"><i class="fas fa-headset"></i> ¿Necesita soporte? Crear un ticket</a>
    </div>
@endsection

@push('js')
<script type="text/javascript">

    // mostrar / ocultar contraseña
    function togglePassword() {
        var input = document.getElementById('password');
        var btn = document.getElementById('togglePass');
        var visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        btn.innerHTML = visible ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        btn.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
    }

    // bloquea / libera el botón mientras se espera al servidor
    var enviando = false;
    function bloquearBoton(bloquear) {
        enviando = bloquear;
        var btn = document.getElementById('btn-login');
        btn.disabled = bloquear;
        btn.innerHTML = bloquear ? '<i class="fas fa-spinner fa-spin"></i> Verificando...' : 'Iniciar sesión';
    }

    // inicio de sesion
    function login() {

        if (enviando) return;

        var usuario = document.getElementById('usuario').value;
        var password = document.getElementById('password').value;

        if(usuario === ''){
            toastr.error('usuario es requerido');
            return;
        }

        if(password === ''){
            toastr.error('contraseña es requerida');
            return;
        }

        bloquearBoton(true);
        openLoading();

        let formData = new FormData();
        formData.append('usuario', usuario);
        formData.append('password', password);

        axios.post('/login', formData, {
        })
            .then((response) => {
                closeLoading();
                verificar(response);
                // si entra, el botón queda bloqueado mientras redirige
                if (response.data.success !== 1) bloquearBoton(false);
            })
            .catch((error) => {
                toastr.error('error al iniciar sesión');
                closeLoading();
                bloquearBoton(false);
            });
    }

    // estados de la verificacion
    function verificar(response) {

        if (response.data.success === 0) {
            toastr.error('validación incorrecta')
        } else if (response.data.success === 1) {
            window.location = response.data.ruta;
        } else if (response.data.success === 2) {
            toastr.error('Datos incorrectos');
        } else if (response.data.success === 3) {
            toastr.error('usuario no encontrado')
        } else {
            toastr.error('error al iniciar sesión');
        }
    }


</script>
@endpush
