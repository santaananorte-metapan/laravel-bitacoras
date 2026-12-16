@extends('adminlte::page')

@section('title', 'Todos los Permisos')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Todos los permisos</h1>
            <p class="text-muted mb-0">Permisos que existen en el sistema. Se asignan a cada rol desde la pantalla de Roles.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Volver a roles
            </a>
            <button type="button" onclick="modalAgregar()" class="btn btn-primary ml-1">
                <i class="fas fa-plus mr-1"></i> Nuevo permiso
            </button>
        </div>
    </div>
@stop

{{-- Activa plugins que necesitas --}}
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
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
@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">
                <div class="card tarjeta-admin">
                    <div class="card-header d-flex align-items-center">
                        <h3 class="card-title mb-0">Lista de permisos</h3>
                        <span class="badge badge-pill badge-primary ml-2" id="total-permisos"></span>
                    </div>
                    <div class="card-body">
                        <div id="tablaDatatable"></div>
                    </div>
                </div>
            </div>
        </section>

        <div class="modal fade" id="modalAgregar">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-key mr-2 text-warning"></i>Nuevo permiso</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border mb-3">
                            <i class="fas fa-info-circle mr-1 text-primary"></i>
                            El permiso se crea aquí, pero para que tenga efecto hay que usarlo en el sistema (por ejemplo, en el menú).
                        </div>
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); agregarPermiso();">
                            <div class="form-group">
                                <label for="nombre-nuevo">Nombre</label>
                                <input type="text" maxlength="200" autocomplete="off" class="form-control" id="nombre-nuevo" placeholder="Ejemplo: ticket.sidebar">
                            </div>
                            <div class="form-group mb-0">
                                <label for="descripcion-nuevo">Descripción</label>
                                <input type="text" maxlength="200" autocomplete="off" class="form-control" id="descripcion-nuevo" placeholder="Para qué sirve el permiso">
                            </div>
                            <button type="submit" class="d-none"></button>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="agregarPermiso()">
                            <i class="fas fa-save mr-1"></i> Guardar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop



@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        const rutaTabla = "{{ url('/admin/roles/permisos-todos/tabla') }}";

        // Carga la tabla y le aplica DataTable (también al recargar después de guardar o eliminar)
        function cargarTabla() {
            $('#tablaDatatable').load(rutaTabla, function () {
                var tabla = $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[0, 'asc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: "full_numbers",
                    columnDefs: [{ targets: 4, searchable: false }],
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todo"]],
                    language: {
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron permisos",
                        sEmptyTable: "Todavía no hay permisos",
                        sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                        sInfoFiltered: "(filtrado de _MAX_)",
                        sSearch: "Buscar:",
                        oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
                        oAria: { sSortAscending: ": ordenar ascendente", sSortDescending: ": ordenar descendente" }
                    },
                    dom:
                        "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "<'table-responsive'tr>" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Permiso o descripción');
                $('#total-permisos').text(tabla.rows().count());
            });
        }

        $(document).ready(cargarTabla);

        function recargar(){
            cargarTabla();
        }

        function modalAgregar(){
            document.getElementById("formulario-nuevo").reset();
            $('#modalAgregar').modal('show');
            setTimeout(function () { $('#nombre-nuevo').trigger('focus'); }, 400);
        }

        function agregarPermiso(){
            var nombre = document.getElementById('nombre-nuevo').value.trim();
            var descripcion = document.getElementById('descripcion-nuevo').value.trim();

            if (nombre === '') {
                toastr.error('Nombre es requerido');
                return;
            }

            if (nombre.length > 200) {
                toastr.error('Máximo 200 caracteres para Nombre');
                return;
            }

            if (descripcion === '') {
                toastr.error('Descripción es requerida');
                return;
            }

            if (descripcion.length > 200) {
                toastr.error('Máximo 200 caracteres para Descripción');
                return;
            }

            var formData = new FormData();
            formData.append('nombre', nombre);
            formData.append('descripcion', descripcion);

            axios.post('/admin/permisos/extra-nuevo', formData)
                .then((response) => {
                    if (response.data.success === 1) {
                        toastr.error('Ya existe un permiso con ese nombre');
                    } else if (response.data.success === 2) {
                        $('#modalAgregar').modal('hide');
                        toastr.success('Permiso agregado');
                        recargar();
                    } else {
                        toastr.error('Error al agregar');
                    }
                })
                .catch(() => {
                    toastr.error('Error al agregar');
                });
        }

        // Confirma antes de eliminar; el borrado se hace dentro de la misma ventana
        function modalBorrar(id, nombre, roles){
            var aviso = roles > 0
                ? '<br><b>' + roles + (roles === 1 ? ' rol lo tiene' : ' roles lo tienen') + '</b> y lo perderán.'
                : '';

            Swal.fire({
                title: '¿Eliminar el permiso?',
                html: '<code>' + $('<div>').text(nombre).html() + '</code><br>Se quitará de todos los roles.' + aviso,
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
                focusCancel: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    var formData = new FormData();
                    formData.append('idpermiso', id);
                    return axios.post('/admin/permisos/extra-borrar', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Permiso eliminado');
                    recargar();
                } else {
                    toastr.error('Error al eliminar');
                }
            });
        }
    </script>
@endsection
