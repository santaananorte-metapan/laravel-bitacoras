@extends('adminlte::page')

@section('title', 'Soporte')

@section('content_header')
    <div class="encabezado-admin">
        <div>
            <h1 class="m-0">Soporte</h1>
            <p class="text-muted mb-0">Registre los soportes técnicos dados a cada unidad.</p>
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
    <link href="{{ asset('css/select2.min.css') }}" rel="stylesheet">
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
                            <h3 class="card-title mb-0"><i class="fas fa-headset mr-2"></i>Nuevo soporte</h3>
                        </div>
                        <form id="form-nuevo" onsubmit="event.preventDefault(); guardarRegistro();" novalidate>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-5 form-group">
                                        <label for="fecha-nuevo">Fecha <span class="req">*</span></label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" id="fecha-nuevo" value="{{ $fechaHora }}">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary" onclick="ponerHoy()">Hoy</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-7 form-group">
                                        <label for="select-unidad">Unidad <span class="req">*</span></label>
                                        <select class="form-control" id="select-unidad">
                                            <option value=""></option>
                                            @foreach($arrayUnidad as $item)
                                                <option value="{{ $item->id }}">{{ $item->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="descripcion-nuevo">Descripción del problema <span class="req">*</span></label>
                                    <textarea class="form-control" id="descripcion-nuevo" rows="3" maxlength="3000"
                                              placeholder="Ejemplo: la impresora no imprime y muestra una luz roja"></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="solucion-nuevo">Solución</label>
                                    <textarea class="form-control" id="solucion-nuevo" rows="2" maxlength="3000"
                                              placeholder="¿Qué se hizo? Ejemplo: se cambió el tóner"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group mb-md-0">
                                        <label>Estado <span class="req">*</span></label>
                                        <div class="opciones-boton">
                                            <input type="radio" name="estado" id="estado-2" value="2" class="op-verde" checked>
                                            <label for="estado-2"><i class="fas fa-check"></i><span>Solucionado</span></label>

                                            <input type="radio" name="estado" id="estado-1" value="1" class="op-ambar">
                                            <label for="estado-1"><i class="fas fa-hourglass-half"></i><span>Pendiente</span></label>
                                        </div>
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
                                    <i class="fas fa-save mr-1"></i> Guardar soporte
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
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>
        var guardando = false;

        $(function () {
            $('#select-unidad').select2({
                placeholder: 'Buscar unidad...',
                width: '100%',
                language: { noResults: function () { return 'No se encontró la unidad'; } }
            }).on('change', function () { $(this).removeClass('campo-invalido'); });

            // Al abrir, el cursor queda en el buscador
            $('#select-unidad').on('select2:open', function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });
        });

        function hoyLocal() {
            var d = new Date();
            d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
            return d.toISOString().slice(0, 10);
        }

        function ponerHoy() {
            $('#fecha-nuevo').val(hoyLocal()).removeClass('is-invalid');
        }

        $('#form-nuevo').on('input change', '.is-invalid', function () { $(this).removeClass('is-invalid'); });

        // Deja el formulario listo para el siguiente soporte (mantiene la unidad y el estado)
        function limpiar() {
            $('#descripcion-nuevo, #solucion-nuevo, #observacion-nuevo').val('');
            ponerHoy();
            $('#descripcion-nuevo').trigger('focus');
        }

        function marcar(id, mensaje) {
            $('#' + id).addClass('is-invalid').trigger('focus');
            toastr.error(mensaje);
        }

        function guardarRegistro() {
            if (guardando) return;

            var fecha = $('#fecha-nuevo').val();
            var unidad = $('#select-unidad').val();
            var descripcion = $('#descripcion-nuevo').val().trim();

            if (!fecha) return marcar('fecha-nuevo', 'Fecha es requerida');
            if (!unidad) {
                $('#select-unidad').addClass('campo-invalido').select2('open');
                return toastr.error('Seleccione la unidad');
            }
            if (!descripcion) return marcar('descripcion-nuevo', 'Describa el problema');

            var formData = new FormData();
            formData.append('fecha', fecha);
            formData.append('unidad', unidad);
            formData.append('descripcion', descripcion);
            formData.append('solucion', $('#solucion-nuevo').val());
            formData.append('estado', $('input[name="estado"]:checked').val());
            formData.append('observacion', $('#observacion-nuevo').val());

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post('/admin/bitacora-soporte/registro', formData)
                .then(function (response) {
                    if (response.data.success === 1) {
                        toastr.success('Soporte registrado');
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
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar soporte');
                });
        }
    </script>
@endsection
