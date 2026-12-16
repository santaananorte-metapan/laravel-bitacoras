@extends('adminlte::page')

@section('title', 'Novedades y Acceso')

@section('content_header')
    <div class="encabezado-admin">
        <div>
            <h1 class="m-0">Novedades y Acceso</h1>
            <p class="text-muted mb-0">Registre las entradas y salidas, y cualquier novedad del turno.</p>
        </div>
    </div>
@stop

@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>

    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/formularios-admin.css') }}?v={{ filemtime(public_path('css/formularios-admin.css')) }}" rel="stylesheet">
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-8 col-lg-10">
                    <div class="card tarjeta-admin">
                        <div class="card-header">
                            <h3 class="card-title mb-0"><i class="fas fa-door-open mr-2"></i>Nuevo registro</h3>
                        </div>
                        <form id="form-nuevo" onsubmit="event.preventDefault(); guardarRegistro();" novalidate>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="fechahora-nuevo">Fecha y hora <span class="req">*</span></label>
                                        <div class="input-group">
                                            <input type="datetime-local" class="form-control" id="fechahora-nuevo" value="{{ $fechaHora }}">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary" onclick="ponerAhora()" title="Poner la hora actual">Ahora</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Tipo de acceso <span class="req">*</span></label>
                                    <div class="opciones-boton">
                                        @foreach($arrayTipoAcceso->sortByDesc('id') as $item)
                                            @php $esEntrada = (int) $item->id === 2; @endphp
                                            <input type="radio" name="acceso" id="acceso-{{ $item->id }}" value="{{ $item->id }}"
                                                   class="{{ $esEntrada ? 'op-verde' : 'op-naranja' }}" {{ $loop->first ? 'checked' : '' }}>
                                            <label for="acceso-{{ $item->id }}">
                                                <i class="fas {{ $esEntrada ? 'fa-sign-in-alt' : 'fa-sign-out-alt' }}"></i>
                                                <span>{{ ucfirst(mb_strtolower($item->nombre)) }}
                                                    <small>{{ $esEntrada ? 'Alguien entra' : 'Alguien sale' }}</small>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="novedades-nuevo">Novedades</label>
                                    <textarea class="form-control" id="novedades-nuevo" rows="2" maxlength="2000"
                                              placeholder="¿Qué pasó? Ejemplo: ingreso de técnico externo al cuarto de servidores"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group mb-md-0">
                                        <label for="equipo-nuevo">Equipo involucrado</label>
                                        <textarea class="form-control" id="equipo-nuevo" rows="2" maxlength="2000"
                                                  placeholder="Ejemplo: servidor principal, switch del 2.º piso"></textarea>
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="observacion-nuevo">Observaciones</label>
                                        <textarea class="form-control" id="observacion-nuevo" rows="2" maxlength="2000"
                                                  placeholder="Detalles adicionales"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center">
                                <button type="button" class="btn btn-light" onclick="limpiar()">
                                    <i class="fas fa-eraser mr-1"></i> Limpiar
                                </button>
                                <button id="btn-guardar" type="submit" class="btn btn-primary ml-auto">
                                    <i class="fas fa-save mr-1"></i> Guardar registro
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
        var guardando = false;

        function ahoraLocal() {
            var d = new Date();
            d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
            return d.toISOString().slice(0, 16);
        }

        function ponerAhora() {
            $('#fechahora-nuevo').val(ahoraLocal()).removeClass('is-invalid');
        }

        // Deja el formulario listo para el siguiente registro (mantiene el tipo elegido)
        function limpiar() {
            $('#novedades-nuevo, #equipo-nuevo, #observacion-nuevo').val('');
            ponerAhora();
            $('#novedades-nuevo').trigger('focus');
        }

        function guardarRegistro() {
            if (guardando) return;

            var fecha = $('#fechahora-nuevo').val();
            var acceso = $('input[name="acceso"]:checked').val();

            if (!fecha) {
                $('#fechahora-nuevo').addClass('is-invalid').trigger('focus');
                return toastr.error('Fecha y hora es requerida');
            }
            if (!acceso) return toastr.error('Elija si es entrada o salida');

            var formData = new FormData();
            formData.append('fecha', fecha);
            formData.append('acceso', acceso);
            formData.append('novedades', $('#novedades-nuevo').val());
            formData.append('equipo', $('#equipo-nuevo').val());
            formData.append('observacion', $('#observacion-nuevo').val());

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post('/admin/bitacora-novedades/registro', formData)
                .then(function (response) {
                    if (response.data.success === 1) {
                        toastr.success('Registrado correctamente');
                        limpiar();
                    } else {
                        toastr.error('Revise los datos e intente de nuevo');
                    }
                })
                .catch(function () {
                    toastr.error('Error al registrar');
                })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar registro');
                });
        }
    </script>
@endsection
