@extends('frontend.login.layout')

@section('titulo', 'Nueva contraseña')

@section('contenido')
    <h1>Nueva contraseña</h1>
    <p class="hint">Escriba y confirme su nueva contraseña.</p>

    <form id="form-restablecer" method="POST" action="{{ route('password.update') }}" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        {{-- El correo viene en el enlace y solo sirve para identificar al usuario: no se muestra --}}
        <input type="hidden" name="email" value="{{ $email }}">

        <div class="field">
            <label for="password">Nueva contraseña<span class="req">*</span></label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="input" maxlength="72" autocomplete="new-password" autofocus>
                <button type="button" class="toggle-pass" data-ver-clave="password,password_confirmation" aria-label="Mostrar contraseña">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            <small class="help">Mínimo 8 caracteres.</small>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmar contraseña<span class="req">*</span></label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="input" maxlength="72" autocomplete="new-password">
        </div>

        <button type="submit" class="btn-login">Guardar nueva contraseña</button>
    </form>
@endsection

@section('enlace')
    <a href="{{ route('login.admin') }}">← Volver a iniciar sesión</a>
@endsection

@push('js')
    <script>
        formularioAcceso('#form-restablecer', function (f) {
            var e = [];
            if (f.email.value.trim() === '') e.push(['email', 'El enlace no está completo. Ábralo de nuevo desde el correo o solicite uno nuevo.']);
            if (f.password.value === '') e.push(['password', 'La nueva contraseña es requerida.']);
            else if (f.password.value.length < 8) e.push(['password', 'La contraseña debe tener al menos 8 caracteres.']);
            if (f.password_confirmation.value === '') e.push(['password_confirmation', 'Confirme la nueva contraseña.']);
            else if (f.password.value !== '' && f.password.value !== f.password_confirmation.value) e.push(['password_confirmation', 'Las contraseñas no coinciden.']);
            return e;
        });
    </script>
@endpush
