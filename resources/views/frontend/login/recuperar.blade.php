@extends('frontend.login.layout')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
    <h1>Recuperar contraseña</h1>
    <p class="hint">Escriba el correo registrado en su usuario y le enviaremos un enlace para crear una nueva contraseña.</p>

    <div id="aviso-enviado" class="alert alert-success" style="display:none"></div>

    <form id="form-recuperar" method="POST" action="{{ route('password.email') }}" autocomplete="off" novalidate>
        @csrf
        <div class="field">
            <label for="email">Correo<span class="req">*</span></label>
            <input type="email" id="email" name="email" class="input" maxlength="150" autocomplete="email" autofocus>
        </div>
        <button type="submit" class="btn-login">Enviar enlace</button>
    </form>
@endsection

@section('enlace')
    <a href="{{ route('login.admin') }}">← Volver a iniciar sesión</a>
@endsection

@push('js')
    <script>
        formularioAcceso('#form-recuperar', function (f) {
            var v = f.email.value.trim();
            if (v === '') return [['email', 'El correo es requerido.']];
            if (!correoValido(v)) return [['email', 'Escriba un correo válido, por ejemplo: nombre@dominio.com']];
            return [];
        }, function (r, f) {
            var aviso = document.getElementById('aviso-enviado');
            aviso.textContent = r.mensaje;
            aviso.style.display = '';
            toastr.success('Solicitud enviada.');
            f.reset();
        });
    </script>
@endpush
