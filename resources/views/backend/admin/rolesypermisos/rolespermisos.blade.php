@extends('adminlte::page')

@section('title', 'Permisos del rol')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Permisos del rol <span class="text-primary text-capitalize">{{ $rol->name }}</span></h1>
            <p class="text-muted mb-0">Los usuarios con este rol podrán usar los permisos de esta lista.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Volver a roles
            </a>
            <button type="button" onclick="modalAgregar()" class="btn btn-primary ml-1">
                <i class="fas fa-plus mr-1"></i> Agregar permiso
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
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="card tarjeta-admin">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">Permisos asignados</h3>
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
                    <h4 class="modal-title"><i class="fas fa-key mr-2 text-warning"></i>Agregar permiso</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="sin-disponibles" class="alert alert-light border mb-0" style="display:none">
                        <i class="fas fa-check-circle mr-1 text-success"></i>
                        Este rol ya tiene todos los permisos que existen.
                    </div>
                    <form id="formulario-nuevo" onsubmit="event.preventDefault(); agregarPermiso();">
                        <div class="form-group mb-0">
                            <label for="permiso-nuevo">Permiso</label>
                            <select class="form-control" id="permiso-nuevo" style="width:100%;">
                                @foreach($permisos as $permiso)
                                    <option value="{{ $permiso->id }}">{{ $permiso->name }}{{ $permiso->description ? ' — '.$permiso->description : '' }}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Solo aparecen los permisos que el rol todavía no tiene.</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btn-agregar" onclick="agregarPermiso()">
                        <i class="fas fa-plus mr-1"></i> Agregar
                    </button>
                </div>
            </div>
        </div>
    </div>
@stop


@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>
        const idRol = {{ $rol->id }};
        const nombreRol = @js($rol->name);
        const rutaTabla = "{{ url('/admin/roles/permisos/tabla') }}/" + idRol;

        $(document).ready(function () {
            $('#permiso-nuevo').select2({
                theme: "bootstrap-5",
                dropdownParent: $('#modalAgregar'),
                language: { noResults: function () { return "Búsqueda no encontrada"; } }
            });

            cargarTabla();
        });

        // Carga la tabla y le aplica DataTable (también al recargar después de agregar o quitar)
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
                    columnDefs: [{ targets: 3, searchable: false }],
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todo"]],
                    language: {
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron permisos",
                        sEmptyTable: "Este rol todavía no tiene permisos",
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
                actualizarDisponibles();
            });
        }

        function recargar(){
            cargarTabla();
        }

        // En el selector solo quedan los permisos que el rol todavía no tiene
        function actualizarDisponibles() {
            var asignados = $('#tabla tbody tr[data-permiso-id]').map(function () { return String($(this).data('permiso-id')); }).get();
            var hayDisponibles = false;
            $('#permiso-nuevo option').each(function () {
                var asignado = asignados.indexOf(this.value) !== -1;
                this.disabled = asignado;
                if (!asignado) hayDisponibles = true;
            });
            var primero = $('#permiso-nuevo option:not(:disabled)').first().val() || null;
            $('#permiso-nuevo').val(primero).trigger('change');
            $('#formulario-nuevo').toggle(hayDisponibles);
            $('#sin-disponibles').toggle(!hayDisponibles);
            $('#btn-agregar').prop('disabled', !hayDisponibles);
        }

        function modalAgregar(){
            actualizarDisponibles();
            $('#modalAgregar').modal('show');
        }

        function agregarPermiso(){
            var idpermiso = $('#permiso-nuevo').val();
            if (!idpermiso) {
                toastr.error('Seleccione un permiso');
                return;
            }

            var formData = new FormData();
            formData.append('idpermiso', idpermiso);
            formData.append('idrol', idRol);

            $('#btn-agregar').prop('disabled', true);
            axios.post('/admin/roles/permiso/agregar', formData)
                .then((response) => {
                    $('#btn-agregar').prop('disabled', false);
                    if (response.data.success === 1) {
                        $('#modalAgregar').modal('hide');
                        toastr.success('Permiso agregado');
                        recargar();
                    } else {
                        toastr.error('Error al agregar');
                    }
                })
                .catch(() => {
                    $('#btn-agregar').prop('disabled', false);
                    toastr.error('Error al agregar');
                });
        }

        // Confirma antes de quitar; se quita dentro de la misma ventana
        function modalBorrar(idpermiso, nombre){
            Swal.fire({
                title: '¿Quitar el permiso?',
                html: '<code>' + $('<div>').text(nombre).html() + '</code><br>Los usuarios con el rol <b>' + $('<div>').text(nombreRol).html() + '</b> ya no lo tendrán.',
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
                focusCancel: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    var formData = new FormData();
                    formData.append('idpermiso', idpermiso);
                    formData.append('idrol', idRol);
                    return axios.post('/admin/roles/permiso/borrar', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo quitar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Permiso quitado del rol');
                    recargar();
                } else {
                    toastr.error('Error al quitar');
                }
            });
        }
    </script>
@endsection
