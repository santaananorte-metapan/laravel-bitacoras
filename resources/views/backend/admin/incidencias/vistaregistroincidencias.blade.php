@extends('adminlte::page')

@section('title', 'Incidencias')

@section('content_header')
    <div class="encabezado-admin">
        <div>
            <h1 class="m-0">Incidencias</h1>
            <p class="text-muted mb-0">Registre las incidencias de ciberseguridad y cómo se atendieron.</p>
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
                            <h3 class="card-title mb-0"><i class="fas fa-shield-virus mr-2"></i>Nueva incidencia</h3>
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
                                        <label for="sistema-nuevo">Sistema afectado</label>
                                        <input type="text" maxlength="3000" class="form-control" id="sistema-nuevo"
                                               placeholder="Ejemplo: correo institucional">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="tipo-nuevo">Tipo de incidente <span class="req">*</span></label>
                                    <input type="text" maxlength="3000" class="form-control" id="tipo-nuevo"
                                           placeholder="Ejemplo: correo de phishing, acceso no autorizado, virus">
                                </div>

                                <div class="form-group">
                                    <label>Nivel <span class="req">*</span></label>
                                    <div class="opciones-boton" style="--cols: 3">
                                        <input type="radio" name="nivel" id="nivel-1" value="1" class="op-verde" checked>
                                        <label for="nivel-1"><i class="fas fa-info"></i><span>Ordinario<small>Poco impacto</small></span></label>

                                        <input type="radio" name="nivel" id="nivel-2" value="2" class="op-ambar">
                                        <label for="nivel-2"><i class="fas fa-exclamation"></i><span>Relevante<small>Afecta a varios</small></span></label>

                                        <input type="radio" name="nivel" id="nivel-3" value="3" class="op-rojo">
                                        <label for="nivel-3"><i class="fas fa-radiation"></i><span>Crítico<small>Detiene el servicio</small></span></label>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group mb-md-0">
                                        <label for="medida-nuevo">Medidas correctivas</label>
                                        <textarea class="form-control" id="medida-nuevo" rows="3" maxlength="3000"
                                                  placeholder="¿Qué se hizo para resolverlo?"></textarea>
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="observacion-nuevo">Observaciones</label>
                                        <textarea class="form-control" id="observacion-nuevo" rows="3" maxlength="3000"
                                                  placeholder="Detalles adicionales"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center">
                                <button type="button" class="btn btn-light" onclick="limpiar()">
                                    <i class="fas fa-eraser mr-1"></i> Limpiar
                                </button>
                                <button id="btn-guardar" type="submit" class="btn btn-primary ml-auto">
                                    <i class="fas fa-save mr-1"></i> Guardar incidencia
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
            $('#fecha-nuevo').val(hoyLocal()).removeClass('is-invalid');
        }

        $('#form-nuevo').on('input change', '.is-invalid', function () { $(this).removeClass('is-invalid'); });

        // Deja el formulario listo para la siguiente incidencia; el nivel vuelve a Ordinario
        function limpiar() {
            $('#sistema-nuevo, #tipo-nuevo, #medida-nuevo, #observacion-nuevo').val('');
            $('#nivel-1').prop('checked', true);
            ponerHoy();
            $('#tipo-nuevo').trigger('focus');
        }

        function marcar(id, mensaje) {
            $('#' + id).addClass('is-invalid').trigger('focus');
            toastr.error(mensaje);
        }

        function guardarRegistro() {
            if (guardando) return;

            var fecha = $('#fecha-nuevo').val();
            var tipo = $('#tipo-nuevo').val().trim();

            if (!fecha) return marcar('fecha-nuevo', 'Fecha es requerida');
            if (!tipo) return marcar('tipo-nuevo', 'Escriba el tipo de incidente');

            var formData = new FormData();
            formData.append('fecha', fecha);
            formData.append('tipo', tipo);
            formData.append('sistema', $('#sistema-nuevo').val());
            formData.append('nivel', $('input[name="nivel"]:checked').val());
            formData.append('medida', $('#medida-nuevo').val());
            formData.append('observacion', $('#observacion-nuevo').val());

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post('/admin/bitacora-incidencias/registro', formData)
                .then(function (response) {
                    if (response.data.success === 1) {
                        toastr.success('Incidencia registrada');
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
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar incidencia');
                });
        }
    </script>
@endsection
