@extends('adminlte::page')

@section('title', 'Mantenimiento')

@section('content_header')
    <div class="encabezado-admin">
        <div>
            <h1 class="m-0">Mantenimiento</h1>
            <p class="text-muted mb-0">Registre los mantenimientos hechos a servidores, sistemas y equipos.</p>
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
                            <h3 class="card-title mb-0"><i class="fas fa-tools mr-2"></i>Nuevo mantenimiento</h3>
                        </div>
                        <form id="form-nuevo" onsubmit="event.preventDefault(); guardarRegistro();" novalidate>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="fecha-nuevo">Fecha <span class="req">*</span></label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" id="fecha-nuevo" value="{{ $fechaHora }}">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary" onclick="ponerHoy()">Hoy</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="equipo-nuevo">Equipo</label>
                                        <input type="text" class="form-control" id="equipo-nuevo" maxlength="2000"
                                               placeholder="Ejemplo: servidor de base de datos">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Tipo de mantenimiento <span class="req">*</span></label>
                                    <div class="opciones-boton" style="--cols: 3">
                                        <input type="radio" name="mantenimiento" id="mant-1" value="1" class="op-azul" checked>
                                        <label for="mant-1"><i class="fas fa-sync-alt"></i><span>Actualización<small>Versiones, parches</small></span></label>

                                        <input type="radio" name="mantenimiento" id="mant-2" value="2" class="op-verde">
                                        <label for="mant-2"><i class="fas fa-shield-alt"></i><span>Preventivo<small>Antes de que falle</small></span></label>

                                        <input type="radio" name="mantenimiento" id="mant-3" value="3" class="op-naranja">
                                        <label for="mant-3"><i class="fas fa-wrench"></i><span>Correctivo<small>Reparar una falla</small></span></label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="descripcion-nuevo">Descripción</label>
                                    <textarea class="form-control" id="descripcion-nuevo" rows="3" maxlength="3000"
                                              placeholder="¿Qué se hizo? Ejemplo: se actualizó el sistema operativo y se reinició el servicio"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group mb-md-0">
                                        <label for="proximo-nuevo">Próximo mantenimiento <span class="opcional">(opcional)</span></label>
                                        <input type="date" class="form-control" id="proximo-nuevo" min="{{ $fechaHora }}">
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="observacion-nuevo">Observaciones</label>
                                        <textarea class="form-control" id="observacion-nuevo" rows="2" maxlength="3000"
                                                  placeholder="Detalles adicionales"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center">
                                <button type="button" class="btn btn-light" onclick="limpiar()">
                                    <i class="fas fa-eraser mr-1"></i> Limpiar
                                </button>
                                <button id="btn-guardar" type="submit" class="btn btn-primary ml-auto">
                                    <i class="fas fa-save mr-1"></i> Guardar mantenimiento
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

        function hoyLocal() {
            var d = new Date();
            d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
            return d.toISOString().slice(0, 10);
        }

        function ponerHoy() {
            $('#fecha-nuevo').val(hoyLocal()).trigger('change').removeClass('is-invalid');
        }

        // El próximo mantenimiento no puede ser antes de la fecha
        $('#fecha-nuevo').on('change', function () {
            $('#proximo-nuevo').attr('min', this.value);
        });

        $('#form-nuevo').on('input change', '.is-invalid', function () { $(this).removeClass('is-invalid'); });

        // Deja el formulario listo para el siguiente registro (mantiene el tipo elegido)
        function limpiar() {
            $('#equipo-nuevo, #descripcion-nuevo, #proximo-nuevo, #observacion-nuevo').val('');
            ponerHoy();
            $('#equipo-nuevo').trigger('focus');
        }

        function marcar(id, mensaje) {
            $('#' + id).addClass('is-invalid').trigger('focus');
            toastr.error(mensaje);
        }

        function guardarRegistro() {
            if (guardando) return;

            var fecha = $('#fecha-nuevo').val();
            var proximo = $('#proximo-nuevo').val();

            if (!fecha) return marcar('fecha-nuevo', 'Fecha es requerida');
            if (proximo && proximo < fecha) return marcar('proximo-nuevo', 'El próximo mantenimiento no puede ser antes de la fecha');

            var formData = new FormData();
            formData.append('fecha', fecha);
            formData.append('equipo', $('#equipo-nuevo').val());
            formData.append('mantenimiento', $('input[name="mantenimiento"]:checked').val());
            formData.append('descripcion', $('#descripcion-nuevo').val());
            formData.append('proximo', proximo);
            formData.append('observacion', $('#observacion-nuevo').val());

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post('/admin/bitacora-mantenimiento/registro', formData)
                .then(function (response) {
                    if (response.data.success === 1) {
                        toastr.success('Mantenimiento registrado');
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
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar mantenimiento');
                });
        }
    </script>
@endsection
