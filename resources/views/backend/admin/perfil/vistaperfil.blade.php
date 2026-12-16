@extends('adminlte::page')

@section('title', 'Mi perfil')

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Mi perfil</h1>
        <p class="text-muted mb-0">Revise sus datos, su correo de recuperación y cambie su contraseña.</p>
    </div>
@stop

@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />

    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@php
    $rol = $usuario->roles->pluck('name')->implode(', ');
    $iniciales = collect(preg_split('/\s+/u', trim($usuario->nombre)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <style>
        .perfil-resumen { text-align: center; padding: 2rem 1.25rem 1.5rem; }
        .perfil-avatar { width: 84px; height: 84px; margin: 0 auto .9rem; border-radius: 50%; display: flex; align-items: center;
            justify-content: center; background: #e0e7ff; color: #4f5bff; font-size: 1.9rem; font-weight: 700; letter-spacing: .02em; }
        .perfil-avatar.ambar { background: #fef3c7; color: #b45309; }
        .perfil-nombre { font-size: 1.25rem; font-weight: 600; margin-bottom: .15rem; }
        .perfil-usuario { color: #6b7280; }
        .perfil-datos { list-style: none; padding: 0; margin: 0; border-top: 1px solid #eef0f3; }
        .perfil-datos li { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .8rem 1.25rem; border-bottom: 1px solid #f3f4f6; }
        .perfil-datos li:last-child { border-bottom: 0; }
        .perfil-datos .etiqueta { color: #6b7280; }
        .perfil-datos .valor { font-weight: 500; text-align: right; word-break: break-all; }
        .tarjeta-admin .card-title i { color: #4f5bff; }
        .tarjeta-admin .card-footer { background: #fff; border-top: 1px solid #eef0f3; padding: .85rem 1.25rem; }
        .ver-clave { cursor: pointer; }
    </style>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                {{-- Resumen --}}
                <div class="col-lg-4">
                    <div class="card tarjeta-admin">
                        <div class="perfil-resumen">
                            <div class="perfil-avatar {{ $usuario->roles->contains('name', 'admin') ? 'ambar' : '' }}">{{ $iniciales ?: '?' }}</div>
                            <div class="perfil-nombre">{{ $usuario->nombre }}</div>
                            <div class="perfil-usuario">{{ '@' . $usuario->usuario }}</div>
                        </div>
                        <ul class="perfil-datos">
                            <li>
                                <span class="etiqueta"><i class="fas fa-user-shield mr-2"></i>Rol</span>
                                <span class="valor text-capitalize">{{ $rol ?: 'Sin rol' }}</span>
                            </li>
                            <li>
                                <span class="etiqueta"><i class="fas fa-envelope mr-2"></i>Correo</span>
                                <span class="valor" id="resumen-correo">
                                    @if($usuario->email) {{ $usuario->email }} @else <span class="text-muted font-weight-normal">Sin correo</span> @endif
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-8">
                    {{-- Correo --}}
                    <div class="card tarjeta-admin">
                        <div class="card-header">
                            <h3 class="card-title mb-0"><i class="fas fa-envelope mr-2"></i>Correo de recuperación</h3>
                        </div>
                        <form onsubmit="event.preventDefault(); guardarCorreo();" novalidate>
                            <div class="card-body">
                                @unless($usuario->email)
                                    <div class="alert alert-warning py-2 mb-3" id="aviso-sin-correo">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        Sin correo no podrá recuperar su contraseña si la olvida.
                                    </div>
                                @endunless
                                <div class="form-group mb-0">
                                    <label for="email">Correo</label>
                                    <input type="email" maxlength="150" class="form-control" id="email" value="{{ $usuario->email }}"
                                           placeholder="nombre@dominio.com" autocomplete="email">
                                    <small class="form-text text-muted">Ahí le llegará el enlace para restablecer la contraseña. Déjelo vacío para quitarlo.</small>
                                </div>
                            </div>
                            <div class="card-footer text-right">
                                <button type="submit" class="btn btn-primary" id="btn-correo">
                                    <i class="fas fa-save mr-1"></i> Guardar correo
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Contraseña --}}
                    <div class="card tarjeta-admin">
                        <div class="card-header">
                            <h3 class="card-title mb-0"><i class="fas fa-key mr-2"></i>Cambiar contraseña</h3>
                        </div>
                        <form id="form-clave" onsubmit="event.preventDefault(); guardarClave();" novalidate>
                            {{-- Ayuda a los gestores de contraseñas a saber de qué cuenta es --}}
                            <input type="text" class="d-none" autocomplete="username" value="{{ $usuario->usuario }}" readonly>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="actual">Contraseña actual</label>
                                    <div class="input-group">
                                        <input type="password" maxlength="100" class="form-control" id="actual" autocomplete="current-password">
                                        <div class="input-group-append">
                                            <span class="input-group-text ver-clave" onclick="verClave(this)" title="Mostrar"><i class="fas fa-eye"></i></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-md-0">
                                        <label for="password">Nueva contraseña</label>
                                        <div class="input-group">
                                            <input type="password" maxlength="16" class="form-control" id="password" autocomplete="new-password" placeholder="Entre 4 y 16 caracteres">
                                            <div class="input-group-append">
                                                <span class="input-group-text ver-clave" onclick="verClave(this)" title="Mostrar"><i class="fas fa-eye"></i></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="password1">Repetir nueva contraseña</label>
                                        <div class="input-group">
                                            <input type="password" maxlength="16" class="form-control" id="password1" autocomplete="new-password">
                                            <div class="input-group-append">
                                                <span class="input-group-text ver-clave" onclick="verClave(this)" title="Mostrar"><i class="fas fa-eye"></i></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-right">
                                <button type="submit" class="btn btn-primary" id="btn-clave">
                                    <i class="fas fa-save mr-1"></i> Cambiar contraseña
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        var enviando = false;

        // Bloquea el botón mientras responde el servidor
        function bloquear(boton, si) {
            enviando = si;
            boton = $(boton);
            if (si) {
                boton.data('texto', boton.html()).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');
            } else {
                boton.prop('disabled', false).html(boton.data('texto'));
            }
        }

        function verClave(boton) {
            var input = $(boton).closest('.input-group').find('input');
            var ver = input.attr('type') === 'password';
            input.attr('type', ver ? 'text' : 'password');
            $(boton).find('i').attr('class', ver ? 'fas fa-eye-slash' : 'fas fa-eye');
        }

        $('#form-clave input, #email').on('input', function () { $(this).removeClass('is-invalid'); });

        function marcar(id, mensaje) {
            $('#' + id).addClass('is-invalid').trigger('focus');
            toastr.error(mensaje);
        }

        function guardarCorreo() {
            if (enviando) return;
            var email = $('#email').val().trim();

            if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                return marcar('email', 'Correo no válido, ejemplo: nombre@dominio.com');
            }

            bloquear('#btn-correo', true);
            axios.post('/admin/editar-perfil/correo', { email: email })
                .then(function (r) {
                    if (r.data.success === 1) {
                        toastr.success(email ? 'Correo guardado' : 'Correo quitado');
                        $('#email').val(r.data.email);
                        $('#resumen-correo').html(r.data.email ? $('<span>').text(r.data.email) : '<span class="text-muted font-weight-normal">Sin correo</span>');
                        $('#aviso-sin-correo').toggle(!r.data.email);
                    } else if (r.data.success === 2) {
                        marcar('email', 'Ese correo ya está registrado en otro usuario');
                    } else {
                        marcar('email', 'Correo no válido');
                    }
                })
                .catch(function () { toastr.error('No se pudo guardar el correo'); })
                .finally(function () { bloquear('#btn-correo', false); });
        }

        function guardarClave() {
            if (enviando) return;
            var actual = $('#actual').val();
            var nueva = $('#password').val();
            var repetida = $('#password1').val();

            if (actual === '') return marcar('actual', 'Escriba su contraseña actual');
            if (nueva.length < 4 || nueva.length > 16) return marcar('password', 'La nueva contraseña debe tener entre 4 y 16 caracteres');
            if (nueva !== repetida) return marcar('password1', 'Las contraseñas no coinciden');

            bloquear('#btn-clave', true);
            axios.post('/admin/editar-perfil/actualizar', { actual: actual, password: nueva, password_confirmacion: repetida })
                .then(function (r) {
                    if (r.data.success === 1) {
                        toastr.success('Contraseña actualizada');
                        document.getElementById('form-clave').reset();
                    } else if (r.data.success === 2) {
                        marcar('actual', 'La contraseña actual no es correcta');
                    } else {
                        toastr.error('Revise la nueva contraseña');
                    }
                })
                .catch(function () { toastr.error('No se pudo cambiar la contraseña'); })
                .finally(function () { bloquear('#btn-clave', false); });
        }
    </script>
@endsection
