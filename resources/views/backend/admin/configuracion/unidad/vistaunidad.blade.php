@extends('adminlte::page')

@section('title', 'Unidades')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Unidades</h1>
            <p class="text-muted mb-0">Son las opciones que la gente elige al crear un ticket de soporte.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="modalUnidad()" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Nueva unidad
            </button>
        </div>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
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
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="card tarjeta-admin">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">Lista de unidades</h3>
                    <span class="badge badge-pill badge-primary ml-2" id="total-unidades"></span>
                </div>
                <div class="card-body">
                    <div id="tablaDatatable">
                        <div class="text-center text-muted p-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Un solo modal para crear y editar --}}
    <div class="modal fade" id="modalUnidad" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="formulario-unidad" onsubmit="event.preventDefault(); guardar();" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="titulo-modal">Nueva unidad</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="id-unidad">
                        <div class="form-group mb-0">
                            <label for="nombre-unidad">Nombre de la unidad</label>
                            <input type="text" maxlength="100" class="form-control" id="nombre-unidad"
                                   autocomplete="off" placeholder="Ejemplo: TESORERIA" style="text-transform: uppercase">
                            <small class="form-text text-muted">Se guarda en mayúsculas.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btn-guardar">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script>
        const RUTA_TABLA = "{{ url('/admin/unidad/tabla') }}";
        let guardando = false;

        function recargar() {
            $('#tablaDatatable').load(RUTA_TABLA, function () {
                if ($.fn.DataTable.isDataTable('#tabla')) {
                    $('#tabla').DataTable().destroy();
                }

                $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[0, 'asc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: 'full_numbers',
                    columnDefs: [{ targets: 2, orderable: false, searchable: false }],
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todo']],
                    pageLength: 25,
                    language: {
                        sLengthMenu: 'Mostrar _MENU_ registros',
                        sZeroRecords: 'No se encontró ninguna unidad',
                        sEmptyTable: 'Todavía no hay unidades',
                        sInfo: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                        sInfoEmpty: 'Mostrando 0 a 0 de 0 registros',
                        sInfoFiltered: '(filtrado de _MAX_)',
                        sSearch: 'Buscar:',
                        oPaginate: { sFirst: 'Primero', sLast: 'Último', sNext: 'Siguiente', sPrevious: 'Anterior' }
                    },
                    dom:
                        "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "<'table-responsive'tr>" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Nombre de la unidad');
                $('#total-unidades').text($('#tabla').data('total'));
            });
        }

        $(function () {
            recargar();

            $('#modalUnidad').on('shown.bs.modal', function () {
                $('#nombre-unidad').trigger('focus').select();
            });

            $('#nombre-unidad').on('input', function () { $(this).removeClass('is-invalid'); });
        });

        function abrirModal(titulo, id, nombre) {
            $('#titulo-modal').text(titulo);
            $('#id-unidad').val(id);
            $('#nombre-unidad').val(nombre).removeClass('is-invalid');
            $('#modalUnidad').modal('show');
        }

        function modalUnidad() {
            abrirModal('Nueva unidad', '', '');
        }

        function informacion(id) {
            openLoading();
            axios.post('/admin/unidad/informacion', { id: id })
                .then(function (r) {
                    closeLoading();
                    if (r.data.success === 1) {
                        abrirModal('Editar unidad', id, r.data.info.nombre);
                    } else {
                        toastr.error('Unidad no encontrada');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Unidad no encontrada');
                });
        }

        function guardar() {
            if (guardando) return;

            const id = $('#id-unidad').val();
            const nombre = $('#nombre-unidad').val().trim();

            if (nombre === '') {
                $('#nombre-unidad').addClass('is-invalid').trigger('focus');
                toastr.error('Escriba el nombre de la unidad');
                return;
            }

            const datos = new FormData();
            datos.append('nombre', nombre);
            if (id) datos.append('id', id);

            guardando = true;
            const boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');

            axios.post(id ? '/admin/unidad/editar' : '/admin/unidad/nuevo', datos)
                .then(function (r) {
                    if (r.data.success === 1) {
                        toastr.success(id ? 'Unidad actualizada' : 'Unidad registrada');
                        $('#modalUnidad').modal('hide');
                        recargar();
                    } else if (r.data.success === 2) {
                        $('#nombre-unidad').addClass('is-invalid').trigger('focus');
                        toastr.error('Ya existe una unidad con ese nombre');
                    } else {
                        toastr.error('No se pudo guardar la unidad');
                    }
                })
                .catch(function () {
                    toastr.error('No se pudo guardar la unidad');
                })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).text('Guardar');
                });
        }

        function borrar(id, nombre) {
            Swal.fire({
                title: '¿Eliminar unidad?',
                html: 'Se eliminará <b>' + $('<div>').text(nombre).html() + '</b>.<br>Esta acción no se puede deshacer.',
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    return axios.post('/admin/unidad/borrar', { id: id })
                        .then(function (r) { return r.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (res) {
                if (!res.value) return;
                if (res.value.success === 1) {
                    toastr.success('Unidad eliminada');
                } else if (res.value.success === 2) {
                    toastr.error('La unidad tiene tickets o soportes, no se puede eliminar');
                } else {
                    toastr.error('No se pudo eliminar la unidad');
                }
                recargar();
            });
        }
    </script>
@endsection
