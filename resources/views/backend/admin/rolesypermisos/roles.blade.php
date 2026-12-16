@extends('adminlte::page')

@section('title', 'Roles')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Roles</h1>
            <p class="text-muted mb-0">Cree roles y asígneles los permisos que podrán usar los usuarios.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="vistaPermisos()" class="btn btn-outline-secondary">
                <i class="fas fa-list-alt mr-1"></i> Lista de permisos
            </button>
            <button type="button" onclick="modalAgregar()" class="btn btn-primary ml-1">
                <i class="fas fa-plus mr-1"></i> Nuevo rol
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
                        <h3 class="card-title mb-0">Lista de roles</h3>
                        <span class="badge badge-pill badge-primary ml-2" id="total-roles"></span>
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
                        <h4 class="modal-title"><i class="fas fa-user-shield mr-2 text-primary"></i>Nuevo rol</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); agregarRol();">
                            <div class="form-group mb-0">
                                <label for="nombre-nuevo">Nombre del rol</label>
                                <input type="text" autocomplete="off" maxlength="30" class="form-control" id="nombre-nuevo" placeholder="Ejemplo: soporte">
                                <small class="form-text text-muted">Máximo 30 caracteres. Después podrá asignarle los permisos.</small>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="agregarRol()">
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
        const rutaTabla = "{{ url('/admin/roles/tabla') }}";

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
                        sZeroRecords: "No se encontraron roles",
                        sEmptyTable: "Todavía no hay roles",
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
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Nombre del rol');
                $('#total-roles').text(tabla.rows().count());
            });
        }

        $(document).ready(cargarTabla);

        function recargar(){
            cargarTabla();
        }

        function verInformacion(id){
            window.location.href = "{{ url('/admin/roles/lista/permisos') }}/" + id;
        }

        // ver todos los permisos que existen
        function vistaPermisos(){
            window.location.href = "{{ url('/admin/roles/permisos/lista') }}";
        }

        function modalAgregar(){
            document.getElementById("formulario-nuevo").reset();
            $('#modalAgregar').modal('show');
            setTimeout(function () { $('#nombre-nuevo').trigger('focus'); }, 400);
        }

        // Confirma antes de eliminar: muestra el nombre del rol y cuántos usuarios lo tienen
        function modalBorrar(id, nombre, usuarios){
            var aviso = usuarios > 0
                ? '<br><b>' + usuarios + (usuarios === 1 ? ' usuario tiene' : ' usuarios tienen') + ' este rol</b> y perderán sus permisos.'
                : '';

            // El borrado se hace dentro de la misma ventana (con su indicador de carga)
            Swal.fire({
                title: '¿Eliminar el rol "' + $('<div>').text(nombre).html() + '"?',
                html: 'Se eliminará el rol con todos sus permisos.' + aviso,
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
                    formData.append('idrol', id);
                    return axios.post('/admin/roles/borrar-global', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Rol eliminado');
                    recargar();
                } else {
                    toastr.error('Error al eliminar');
                }
            });
        }

        function agregarRol(){
            var nombre = document.getElementById('nombre-nuevo').value.trim();

            if (nombre === '') {
                toastr.error('Nombre es requerido');
                return;
            }

            if (nombre.length > 30) {
                toastr.error('Máximo 30 caracteres para Nombre');
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('nombre', nombre);

            axios.post('/admin/permisos/nuevo-rol', formData)
                .then((response) => {
                    closeLoading();

                    if (response.data.success === 1) {
                        toastr.error('Ya existe un rol con ese nombre');
                    } else if (response.data.success === 2) {
                        $('#modalAgregar').modal('hide');
                        toastr.success('Rol agregado');
                        recargar();
                    } else {
                        toastr.error('Error al guardar');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Error al guardar');
                });
        }
    </script>
@endsection
