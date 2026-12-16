@extends('adminlte::page')

@section('title', 'Lista - Novedades y Acceso')

@section('content_header')
    <h1>Lista - Novedades y Acceso</h1>
@stop
{{-- Activa plugins que necesitas --}}
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">


    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@section('content')

    <div id="divcontenedor">

        <section class="content-header">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <label>Usuario: {{ $infoUsuario->nombre }}</label>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item">Bitacoras</li>
                        <li class="breadcrumb-item active">Listado Acceso y Novedades</li>
                    </ol>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-gray-dark">
                    <div class="card-header">
                        <h3 class="card-title">Listado de Acceso y Novedades</h3>
                        @include('backend.admin.partials.botonesexportar', ['tipo' => 'acceso'])
                    </div>
                    <div class="card-body">

                        {{-- FILTROS DE FECHA --}}
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <label>Desde</label>
                                <input type="date" class="form-control" id="filtro-desde">
                            </div>
                            <div class="col-md-2">
                                <label>Hasta</label>
                                <input type="date" class="form-control" id="filtro-hasta">
                            </div>
                            <div class="col-md-3">
                                <label>Usuario</label>
                                <select class="form-control" id="filtro-usuario">
                                    <option value="">Todos</option>
                                    @foreach($arrayUsuarios as $usuario)
                                        <option value="{{ $usuario->id }}">{{ $usuario->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Tipo de acceso</label>
                                <select class="form-control" id="filtro-acceso">
                                    <option value="">Todos</option>
                                    @foreach($arrayTipoAcceso as $tipo)
                                        <option value="{{ $tipo->id }}">{{ mb_convert_case($tipo->nombre, MB_CASE_TITLE) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" class="btn btn-primary mr-2" onclick="filtrar()">
                                    <i class="fas fa-search"></i> Filtrar
                                </button>
                                <button type="button" class="btn btn-default" onclick="limpiarFiltro()">
                                    Limpiar
                                </button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div id="tablaDatatable">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>



        <!-- modal editar -->
        <div class="modal fade" id="modalEditar">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Editar Registro</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-editar">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">

                                        <div class="form-group">
                                            <input type="hidden" id="id-editar">
                                        </div>

                                        <div class="form-group" style="width: 30%">
                                            <label>Fecha y hora</label>
                                            <input type="datetime-local" class="form-control" id="fechahora-nuevo" value="">
                                        </div>

                                        <div class="form-group">
                                            <label>Tipo de Acceso:</label>
                                            <br>
                                            <select width="100%" class="form-control" id="select-acceso">
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Novedades</label>
                                            <input type="text" class="form-control" id="novedades-nuevo" placeholder="Novedades">
                                        </div>

                                        <div class="form-group">
                                            <label>Equipo involucrado</label>
                                            <input type="text" class="form-control" id="equipo-nuevo" placeholder="Equipo involucrado">
                                        </div>

                                        <div class="form-group">
                                            <label>Observaciones</label>
                                            <input type="text" class="form-control" id="observacion-nuevo" placeholder="Observaciones">
                                        </div>



                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" id="btn-guardar" class="btn btn-success btn-sm" onclick="editar()">Actualizar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>


@stop



@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    @include('backend.admin.partials.scriptsexportar')
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>
    <script>
        $(function () {
            const ruta = "{{ url('/admin/bitacora/lista/novedadesacceso/tabla') }}";

            // filtros que usan la tabla y el PDF
            window.filtrosListado = function () {
                return {
                    desde: $('#filtro-desde').val(),
                    hasta: $('#filtro-hasta').val(),
                    usuario: $('#filtro-usuario').val(),
                    acceso: $('#filtro-acceso').val()
                };
            };

            function initDataTable() {
                // Si ya hay instancia, destrúyela antes de re-crear
                if ($.fn.DataTable.isDataTable('#tabla')) {
                    $('#tabla').DataTable().destroy();
                }

                // Inicializa
                $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: "full_numbers",
                    lengthMenu: [[100, 150, -1], [100, 150, "Todo"]],
                    language: {
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron resultados",
                        sEmptyTable: "Ningún dato disponible en esta tabla",
                        sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                        sInfoFiltered: "(filtrado de _MAX_ registros)",
                        sSearch: "Buscar:",
                        oPaginate: {sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior"},
                        oAria: {sSortAscending: ": Orden ascendente", sSortDescending: ": Orden descendente"}
                    },
                    buttons: [Exportar.botonExcel('acceso_y_novedades')],
                    dom:
                        "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "tr" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                // Estilitos
                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').css('display', 'inline-block');
            }

            function cargarTabla() {
                const params = $.param(Exportar.filtros());
                $('#tablaDatatable').load(ruta + (params ? '?' + params : ''), function () {
                    // AQUI debe existir exactamente un <table id="tabla"> en la parcial
                    initDataTable();
                });
            }

            // Primera carga
            cargarTabla();

            // Exponer recarga para tus flujos (crear/editar)
            window.recargar = function () {
                cargarTabla();
            };

            window.filtrar = function () {
                if (Exportar.fechasValidas()) cargarTabla();
            };

            window.limpiarFiltro = function () {
                $('#filtro-desde').val('');
                $('#filtro-hasta').val('');
                $('#filtro-usuario').val('');
                $('#filtro-acceso').val('');
                cargarTabla();
            };
        });
    </script>


    <script>


        function modalAgregar(){
            document.getElementById("formulario-nuevo").reset();
            $('#modalAgregar').modal('show');
        }

        function informacion(id){
            openLoading();
            document.getElementById("formulario-editar").reset();

            axios.post('/admin/bitacora/novedadesacceso/informacion',{
                'id': id
            })
                .then((response) => {
                    closeLoading();
                    if(response.data.success === 1){
                        $('#modalEditar').modal('show');
                        $('#id-editar').val(id);
                        $('#fechahora-nuevo').val(response.data.info.fecha);

                        $('#novedades-nuevo').val(response.data.info.novedad);
                        $('#equipo-nuevo').val(response.data.info.equipo_involucrado);
                        $('#observacion-nuevo').val(response.data.info.observaciones);

                        document.getElementById("select-acceso").options.length = 0;

                        $.each(response.data.arrayTipoAcceso, function( key, val ){
                            if(response.data.info.id_acceso == val.id){
                                $('#select-acceso').append('<option value="' +val.id +'" selected="selected">'+ val.nombre +'</option>');
                            }else{
                                $('#select-acceso').append('<option value="' +val.id +'">'+ val.nombre +'</option>');
                            }
                        });

                    }else{
                        toastr.error('Información no encontrada');
                    }
                })
                .catch((error) => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function editar(){
            var id = document.getElementById('id-editar').value;

            var fecha = document.getElementById('fechahora-nuevo').value;
            var selectAcceso = document.getElementById('select-acceso').value;

            var novedades = document.getElementById('novedades-nuevo').value;
            var equipo = document.getElementById('equipo-nuevo').value;
            var observacion = document.getElementById('observacion-nuevo').value;

            if(fecha === ''){
                toastr.error('Fecha y Hora es requerida');
                return;
            }

            if(selectAcceso === ''){
                toastr.error('Acceso es requerida');
                return;
            }

            const btnGuardar = document.getElementById('btn-guardar');

            // Desactivar botón al iniciar
            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';

            openLoading();
            var formData = new FormData();
            formData.append('id', id);
            formData.append('fecha', fecha);
            formData.append('acceso', selectAcceso);
            formData.append('novedades', novedades);
            formData.append('equipo', equipo);
            formData.append('observacion', observacion);

            axios.post('/admin/bitacora/novedadesacceso/actualizar', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Actualizado correctamente');
                        $('#modalEditar').modal('hide');
                        recargar();
                    } else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch((error) => {
                    toastr.error('Error al registrar');
                    closeLoading();
                })
                .finally(() => {
                    // Reactivar botón al finalizar
                    resetButton();
                });

            // Función interna para restaurar el botón
            function resetButton() {
                btnGuardar.disabled = false;
                btnGuardar.textContent = 'Guardar';
            }
        }

    </script>



@endsection

